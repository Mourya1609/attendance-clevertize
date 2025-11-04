import { useEffect } from "react";

function App() {
  useEffect(() => {
    // Redirect to the HTML/CSS/JS login page
    window.location.href = "/index.html";
  }, []);

  return (
    <div style={{ 
      display: 'flex', 
      alignItems: 'center', 
      justifyContent: 'center', 
      minHeight: '100vh',
      background: 'linear-gradient(135deg, #667eea 0%, #764ba2 100%)',
      color: 'white',
      fontFamily: 'Inter, sans-serif'
    }}>
      <div style={{ textAlign: 'center' }}>
        <h1>Redirecting to Leave & Attendance System...</h1>
        <p>Loading your attendance management portal</p>
      </div>
    </div>
  );
}

export default App;
