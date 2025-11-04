<?php
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/database.php';
require_once __DIR__ . '/auth.php';

echo "Seeding database...\n";

try {
    $db = Database::getInstance();
    
    // Check if admin already exists
    $existingAdmin = $db->findOne('users', ['email' => 'admin@example.com']);
    
    if ($existingAdmin) {
        echo "Admin user already exists.\n";
    } else {
        // Create admin user
        $userId = $db->insertOne('users', [
            'name' => 'Administrator',
            'email' => 'admin@example.com',
            'password_hash' => Auth::hashPassword('admin123'),
            'role' => ROLE_ADMIN,
            'department' => null,
            'employment_type' => null,
            'leave_balance' => 0
        ]);
        
        echo "Admin user created successfully!\n";
        echo "Email: admin@example.com\n";
        echo "Password: admin123\n";
    }
    
    // Create some sample users
    $sampleUsers = [
        [
            'name' => 'John Manager',
            'email' => 'john.manager@example.com',
            'password' => 'password123',
            'role' => ROLE_MANAGER,
            'department' => DEPT_ART,
            'leave_balance' => 20
        ],
        [
            'name' => 'Jane CEO',
            'email' => 'jane.ceo@example.com',
            'password' => 'password123',
            'role' => ROLE_CEO,
            'department' => null,
            'leave_balance' => 0
        ],
        [
            'name' => 'Bob Team',
            'email' => 'bob.team@example.com',
            'password' => 'password123',
            'role' => ROLE_TEAM_MEMBER,
            'department' => DEPT_ART,
            'leave_balance' => 20
        ]
    ];
    
    foreach ($sampleUsers as $userData) {
        $existing = $db->findOne('users', ['email' => $userData['email']]);
        if (!$existing) {
            $db->insertOne('users', [
                'name' => $userData['name'],
                'email' => $userData['email'],
                'password_hash' => Auth::hashPassword($userData['password']),
                'role' => $userData['role'],
                'department' => $userData['department'],
                'employment_type' => 'FULL_TIME',
                'leave_balance' => (float)$userData['leave_balance']
            ]);
            echo "Created user: {$userData['email']}\n";
        }
    }
    
    echo "\nDatabase seeding completed!\n";
} catch (Exception $e) {
    echo "Error: " . $e->getMessage() . "\n";
    exit(1);
}
