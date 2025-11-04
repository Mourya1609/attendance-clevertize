from fastapi import FastAPI, APIRouter, HTTPException, Depends
from fastapi.security import HTTPBearer, HTTPAuthorizationCredentials
from fastapi.staticfiles import StaticFiles
from fastapi.responses import FileResponse
from dotenv import load_dotenv
from starlette.middleware.cors import CORSMiddleware
from motor.motor_asyncio import AsyncIOMotorClient
import os
import logging
from pathlib import Path
from pydantic import BaseModel
from typing import Optional
from datetime import datetime, timezone
from passlib.hash import bcrypt
import jwt
from bson import ObjectId

ROOT_DIR = Path(__file__).parent
load_dotenv(ROOT_DIR / '.env')

# MongoDB connection
mongo_url = os.environ['MONGO_URL']
client = AsyncIOMotorClient(mongo_url)
db_name = os.environ.get('DB_NAME', 'attendance_system')
db = client[db_name]

# JWT Configuration
JWT_SECRET = os.environ.get('JWT_SECRET', 'your-secret-key-change-this-in-production')
JWT_ALGORITHM = 'HS256'

# Create the main app
app = FastAPI()

# Create API router
api_router = APIRouter(prefix="/api")

# Security
security = HTTPBearer()

# Constants
ROLE_TEAM_MEMBER = 'TEAM_MEMBER'
ROLE_MANAGER = 'MANAGER'
ROLE_CEO = 'CEO'
ROLE_ADMIN = 'ADMIN'

LEAVE_PENDING = 'PENDING'
LEAVE_APPROVED = 'APPROVED'
LEAVE_REJECTED = 'REJECTED'

# Pydantic Models
class LoginRequest(BaseModel):
    email: str
    password: str

class UserCreate(BaseModel):
    name: str
    email: str
    password: str
    role: str = ROLE_TEAM_MEMBER
    department: Optional[str] = None
    employment_type: Optional[str] = None
    leave_balance: float = 20.0

class LeaveRequestCreate(BaseModel):
    start_date: str
    end_date: str
    days: float
    reason: Optional[str] = None

class LeaveRequestAction(BaseModel):
    action: str
    comment: Optional[str] = None

class AttendanceCreate(BaseModel):
    date: Optional[str] = None
    status: str = 'PRESENT'

# Helper functions
def create_token(user_id: str, email: str, role: str) -> str:
    payload = {
        'user_id': user_id,
        'email': email,
        'role': role,
        'exp': datetime.now(timezone.utc).timestamp() + (60 * 60 * 24)
    }
    return jwt.encode(payload, JWT_SECRET, algorithm=JWT_ALGORITHM)

def verify_token(token: str):
    try:
        payload = jwt.decode(token, JWT_SECRET, algorithms=[JWT_ALGORITHM])
        return payload
    except:
        raise HTTPException(status_code=401, detail="Invalid token")

async def get_current_user(credentials: HTTPAuthorizationCredentials = Depends(security)):
    token = credentials.credentials
    payload = verify_token(token)
    return payload

# Auth Routes
@api_router.post("/auth/login")
async def login(request: LoginRequest):
    user = await db.users.find_one({"email": request.email})
    
    if not user or not bcrypt.verify(request.password, user['password_hash']):
        raise HTTPException(status_code=401, detail="Invalid credentials")
    
    token = create_token(str(user['_id']), user['email'], user['role'])
    
    return {
        "token": token,
        "user": {
            "id": str(user['_id']),
            "name": user['name'],
            "email": user['email'],
            "role": user['role'],
            "department": user.get('department'),
            "leave_balance": user.get('leave_balance', 20.0)
        }
    }

@api_router.get("/auth/me")
async def get_me(current_user: dict = Depends(get_current_user)):
    user = await db.users.find_one({"_id": ObjectId(current_user['user_id'])})
    
    if not user:
        raise HTTPException(status_code=404, detail="User not found")
    
    return {
        "id": str(user['_id']),
        "name": user['name'],
        "email": user['email'],
        "role": user['role'],
        "department": user.get('department'),
        "leave_balance": user.get('leave_balance', 20.0)
    }

# User Routes
@api_router.get("/users")
async def get_users(current_user: dict = Depends(get_current_user)):
    if current_user['role'] not in [ROLE_ADMIN, ROLE_CEO]:
        raise HTTPException(status_code=403, detail="Forbidden")
    
    users = await db.users.find({}).to_list(1000)
    
    return [{
        "id": str(user['_id']),
        "name": user['name'],
        "email": user['email'],
        "role": user['role'],
        "department": user.get('department'),
        "employment_type": user.get('employment_type'),
        "leave_balance": user.get('leave_balance', 20.0)
    } for user in users]

@api_router.post("/users")
async def create_user(user_data: UserCreate, current_user: dict = Depends(get_current_user)):
    if current_user['role'] != ROLE_ADMIN:
        raise HTTPException(status_code=403, detail="Forbidden")
    
    existing = await db.users.find_one({"email": user_data.email})
    if existing:
        raise HTTPException(status_code=400, detail="Email already exists")
    
    user_dict = user_data.model_dump()
    user_dict['password_hash'] = bcrypt.hash(user_dict.pop('password'))
    user_dict['created_at'] = datetime.now(timezone.utc)
    
    result = await db.users.insert_one(user_dict)
    
    return {
        "id": str(result.inserted_id),
        "name": user_data.name,
        "email": user_data.email,
        "role": user_data.role
    }

@api_router.delete("/users/{user_id}")
async def delete_user(user_id: str, current_user: dict = Depends(get_current_user)):
    if current_user['role'] != ROLE_ADMIN:
        raise HTTPException(status_code=403, detail="Forbidden")
    
    await db.users.delete_one({"_id": ObjectId(user_id)})
    return {"success": True}

# Leave Routes
@api_router.get("/leave")
async def get_leave_requests(current_user: dict = Depends(get_current_user)):
    if current_user['role'] in [ROLE_ADMIN, ROLE_CEO]:
        requests = await db.leave_requests.find({}).sort("created_at", -1).to_list(1000)
    elif current_user['role'] == ROLE_MANAGER:
        user = await db.users.find_one({"_id": ObjectId(current_user['user_id'])})
        requests = await db.leave_requests.find({
            "department": user.get('department'),
            "status": LEAVE_PENDING
        }).sort("created_at", -1).to_list(1000)
    else:
        requests = await db.leave_requests.find({
            "user_id": current_user['user_id']
        }).sort("created_at", -1).to_list(1000)
    
    return [{
        "id": str(req['_id']),
        "user_id": req['user_id'],
        "user_name": req.get('user_name', ''),
        "start_date": req['start_date'],
        "end_date": req['end_date'],
        "days": req['days'],
        "reason": req.get('reason', ''),
        "status": req['status'],
        "comment": req.get('comment', ''),
        "created_at": req.get('created_at', datetime.now(timezone.utc)).isoformat()
    } for req in requests]

@api_router.post("/leave")
async def create_leave_request(request: LeaveRequestCreate, current_user: dict = Depends(get_current_user)):
    user = await db.users.find_one({"_id": ObjectId(current_user['user_id'])})
    
    request_dict = {
        "user_id": current_user['user_id'],
        "user_name": user['name'],
        "department": user.get('department'),
        "start_date": request.start_date,
        "end_date": request.end_date,
        "days": request.days,
        "reason": request.reason,
        "status": LEAVE_PENDING,
        "created_at": datetime.now(timezone.utc)
    }
    
    result = await db.leave_requests.insert_one(request_dict)
    
    return {
        "id": str(result.inserted_id),
        "status": LEAVE_PENDING
    }

@api_router.put("/leave/{request_id}")
async def update_leave_request(
    request_id: str,
    action: LeaveRequestAction,
    current_user: dict = Depends(get_current_user)
):
    if current_user['role'] not in [ROLE_MANAGER, ROLE_CEO]:
        raise HTTPException(status_code=403, detail="Forbidden")
    
    leave_request = await db.leave_requests.find_one({"_id": ObjectId(request_id)})
    if not leave_request:
        raise HTTPException(status_code=404, detail="Request not found")
    
    new_status = LEAVE_APPROVED if action.action == 'approve' else LEAVE_REJECTED
    
    await db.leave_requests.update_one(
        {"_id": ObjectId(request_id)},
        {"$set": {
            "status": new_status,
            "comment": action.comment,
            "decided_by": current_user['user_id'],
            "decided_at": datetime.now(timezone.utc)
        }}
    )
    
    if new_status == LEAVE_APPROVED:
        user = await db.users.find_one({"_id": ObjectId(leave_request['user_id'])})
        new_balance = max(0, user.get('leave_balance', 20.0) - leave_request['days'])
        await db.users.update_one(
            {"_id": ObjectId(leave_request['user_id'])},
            {"$set": {"leave_balance": new_balance}}
        )
    
    return {"success": True, "status": new_status}

# Attendance Routes
@api_router.get("/attendance")
async def get_attendance(date: Optional[str] = None, current_user: dict = Depends(get_current_user)):
    if date is None:
        date = datetime.now().strftime('%Y-%m-%d')
    
    if current_user['role'] in [ROLE_ADMIN, ROLE_MANAGER, ROLE_CEO]:
        records = await db.attendance.find({"att_date": date}).to_list(1000)
    else:
        records = await db.attendance.find({
            "user_id": current_user['user_id'],
            "att_date": date
        }).to_list(1000)
    
    return [{
        "id": str(rec['_id']),
        "user_id": rec['user_id'],
        "user_name": rec.get('user_name', ''),
        "att_date": rec['att_date'],
        "status": rec['status'],
        "created_at": rec.get('created_at', datetime.now(timezone.utc)).isoformat()
    } for rec in records]

@api_router.post("/attendance")
async def mark_attendance(attendance: AttendanceCreate, current_user: dict = Depends(get_current_user)):
    date = attendance.date if attendance.date else datetime.now().strftime('%Y-%m-%d')
    
    user = await db.users.find_one({"_id": ObjectId(current_user['user_id'])})
    
    existing = await db.attendance.find_one({
        "user_id": current_user['user_id'],
        "att_date": date
    })
    
    if existing:
        await db.attendance.update_one(
            {"_id": existing['_id']},
            {"$set": {"status": attendance.status}}
        )
        return {"id": str(existing['_id']), "updated": True}
    else:
        result = await db.attendance.insert_one({
            "user_id": current_user['user_id'],
            "user_name": user['name'],
            "att_date": date,
            "status": attendance.status,
            "created_at": datetime.now(timezone.utc)
        })
        return {"id": str(result.inserted_id), "created": True}

# Include the router
app.include_router(api_router)

# CORS
app.add_middleware(
    CORSMiddleware,
    allow_credentials=True,
    allow_origins=os.environ.get('CORS_ORIGINS', '*').split(','),
    allow_methods=["*"],
    allow_headers=["*"],
)

# Serve static files
@app.get("/")
async def serve_index():
    return FileResponse("/app/frontend/public/index.html")

@app.get("/{filename}.html")
async def serve_html(filename: str):
    file_path = Path(f"/app/frontend/public/{filename}.html")
    if file_path.exists():
        return FileResponse(file_path)
    raise HTTPException(status_code=404, detail="Not found")

app.mount("/css", StaticFiles(directory="/app/frontend/public/css"), name="css")
app.mount("/js", StaticFiles(directory="/app/frontend/public/js"), name="js")

# Logging
logging.basicConfig(
    level=logging.INFO,
    format='%(asctime)s - %(name)s - %(levelname)s - %(message)s'
)
logger = logging.getLogger(__name__)

@app.on_event("startup")
async def startup_event():
    admin = await db.users.find_one({"email": "admin@example.com"})
    if not admin:
        await db.users.insert_one({
            "name": "Administrator",
            "email": "admin@example.com",
            "password_hash": bcrypt.hash("admin123"),
            "role": ROLE_ADMIN,
            "department": None,
            "employment_type": None,
            "leave_balance": 0,
            "created_at": datetime.now(timezone.utc)
        })
        logger.info("Admin user created: admin@example.com / admin123")

@app.on_event("shutdown")
async def shutdown_db_client():
    client.close()
