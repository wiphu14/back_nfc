<?php
/**
 * Admin Login Page - Complete Fixed Version
 * แก้ไขให้รองรับทุกกรณีและทำงานได้แน่นอน
 */

// Start session
session_start();

// If already logged in, redirect to dashboard
if (isset($_SESSION['admin_user_id'])) {
    header('Location: index.php');
    exit();
}

// Include required files
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';

$error = '';
$success = '';

// Check for flash messages
$flash = getFlash();
if ($flash) {
    if ($flash['type'] === 'success') {
        $success = $flash['message'];
    } else {
        $error = $flash['message'];
    }
}

// Handle login form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';

    if (empty($username) || empty($password)) {
        $error = 'กรุณากรอกชื่อผู้ใช้และรหัสผ่าน';
    } else {
        try {
            $database = new Database();
            $db = $database->getConnection();

            if (!$db) {
                throw new Exception('ไม่สามารถเชื่อมต่อฐานข้อมูลได้');
            }

            // ตรวจสอบคอลัมน์ที่มีอยู่
            $checkPasswordHash = $db->query("SHOW COLUMNS FROM users LIKE 'password_hash'")->rowCount() > 0;
            $checkPassword = $db->query("SHOW COLUMNS FROM users LIKE 'password'")->rowCount() > 0;
            $checkIsActive = $db->query("SHOW COLUMNS FROM users LIKE 'is_active'")->rowCount() > 0;

            // กำหนดชื่อคอลัมน์ที่จะใช้
            $passwordColumn = null;
            if ($checkPasswordHash) {
                $passwordColumn = 'password_hash';
            } elseif ($checkPassword) {
                $passwordColumn = 'password';
            }

            if (!$passwordColumn) {
                throw new Exception('โครงสร้างฐานข้อมูลไม่ถูกต้อง');
            }

            // สร้าง query เพื่อดึงข้อมูลผู้ใช้และองค์กร
            $selectColumns = "u.id, u.username, u.{$passwordColumn} as user_password, u.full_name, 
                            u.email, u.phone, u.role, u.status, u.organization_id";
            
            if ($checkIsActive) {
                $selectColumns .= ", u.is_active";
            }

            // Join กับ organizations table
            $query = "SELECT {$selectColumns},
                      COALESCE(o.name, o.org_name, 'องค์กร') as organization_name
                      FROM users u
                      LEFT JOIN organizations o ON u.organization_id = o.id
                      WHERE u.username = :username 
                      LIMIT 1";
            
            $stmt = $db->prepare($query);
            $stmt->bindParam(':username', $username, PDO::PARAM_STR);
            $stmt->execute();

            if ($stmt->rowCount() === 0) {
                $error = 'ชื่อผู้ใช้หรือรหัสผ่านไม่ถูกต้อง';
            } else {
                $user = $stmt->fetch(PDO::FETCH_ASSOC);

                // ตรวจสอบว่าเป็น admin หรือไม่
                if ($user['role'] !== 'admin' && $user['role'] !== 'super_admin') {
                    $error = 'คุณไม่มีสิทธิ์เข้าถึงระบบผู้ดูแล';
                } else {
                    // ตรวจสอบสถานะ
                    $isAccountActive = true;
                    
                    if ($user['status'] !== 'active') {
                        $isAccountActive = false;
                    }
                    
                    if ($checkIsActive && isset($user['is_active']) && $user['is_active'] != 1) {
                        $isAccountActive = false;
                    }

                    if (!$isAccountActive) {
                        $error = 'บัญชีของคุณถูกระงับการใช้งาน';
                    } else {
                        // ตรวจสอบรหัสผ่าน
                        $storedPassword = $user['user_password'] ?? '';
                        $passwordMatch = false;

                        if (empty($storedPassword)) {
                            $error = 'ข้อมูลรหัสผ่านไม่ถูกต้อง';
                        } else {
                            // ตรวจสอบว่าเป็น hashed password หรือ plain text
                            $info = password_get_info($storedPassword);
                            
                            if ($info['algo'] !== null && $info['algo'] !== 0) {
                                // Password is hashed - ใช้ password_verify
                                $passwordMatch = password_verify($password, $storedPassword);
                            } else {
                                // Password is plain text - เปรียบเทียบตรงๆ
                                $passwordMatch = ($password === $storedPassword);
                                
                                // ถ้าตรงกัน ให้ hash ใหม่
                                if ($passwordMatch) {
                                    try {
                                        $newHash = password_hash($password, PASSWORD_DEFAULT);
                                        $updateQuery = "UPDATE users SET {$passwordColumn} = :password WHERE id = :id";
                                        $updateStmt = $db->prepare($updateQuery);
                                        $updateStmt->execute([
                                            ':password' => $newHash,
                                            ':id' => $user['id']
                                        ]);
                                    } catch (PDOException $e) {
                                        error_log('Password rehash error: ' . $e->getMessage());
                                    }
                                }
                            }

                            if ($passwordMatch) {
                                // Login สำเร็จ!
                                $_SESSION['admin_user_id'] = $user['id'];
                                $_SESSION['admin_username'] = $user['username'];
                                $_SESSION['admin_full_name'] = $user['full_name'];
                                $_SESSION['admin_email'] = $user['email'] ?? null;
                                $_SESSION['admin_role'] = $user['role'];
                                $_SESSION['admin_organization_id'] = $user['organization_id'] ?? 1;
                                $_SESSION['admin_organization_name'] = $user['organization_name'] ?? 'องค์กร';
                                $_SESSION['admin_login_time'] = time();

                                // Update last login
                                try {
                                    $updateQuery = "UPDATE users SET last_login = NOW() WHERE id = :id";
                                    $updateStmt = $db->prepare($updateQuery);
                                    $updateStmt->execute([':id' => $user['id']]);
                                } catch (PDOException $e) {
                                    // Silent fail
                                }

                                // Log activity
                                try {
                                    if (function_exists('logActivity')) {
                                        logActivity($db, $user['id'], 'ADMIN_LOGIN', null, null, 'Admin logged in successfully');
                                    }
                                } catch (Exception $e) {
                                    // Silent fail
                                }

                                // Redirect to dashboard
                                header('Location: index.php');
                                exit();
                            } else {
                                $error = 'ชื่อผู้ใช้หรือรหัสผ่านไม่ถูกต้อง';
                            }
                        }
                    }
                }
            }
        } catch (PDOException $e) {
            $error = 'เกิดข้อผิดพลาดในการเชื่อมต่อฐานข้อมูล';
            error_log('Login DB Error: ' . $e->getMessage());
        } catch (Exception $e) {
            $error = 'เกิดข้อผิดพลาด: ' . $e->getMessage();
            error_log('Login Error: ' . $e->getMessage());
        }
    }
}
?>
<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>เข้าสู่ระบบ Admin - <?php echo APP_NAME; ?></title>
    
    <!-- Bootstrap CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Bootstrap Icons -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css">
    
    <style>
        body {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            display: flex;
            align-items: center;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }
        .login-container {
            max-width: 450px;
            width: 100%;
            margin: 0 auto;
            padding: 20px;
        }
        .login-card {
            border: none;
            border-radius: 1rem;
            box-shadow: 0 10px 40px rgba(0, 0, 0, 0.3);
            overflow: hidden;
        }
        .login-header {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 2.5rem 2rem;
            text-align: center;
        }
        .login-header .icon-wrapper {
            width: 80px;
            height: 80px;
            margin: 0 auto 1rem;
            background: rgba(255, 255, 255, 0.2);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
        }
        .login-body {
            padding: 2rem;
            background: white;
        }
        .form-control {
            padding: 0.75rem 1rem;
            border-radius: 0.5rem;
            border: 2px solid #e0e0e0;
            transition: all 0.3s;
        }
        .form-control:focus {
            border-color: #667eea;
            box-shadow: 0 0 0 0.2rem rgba(102, 126, 234, 0.25);
        }
        .btn-login {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            border: none;
            padding: 0.875rem;
            font-weight: 600;
            border-radius: 0.5rem;
            transition: all 0.3s;
        }
        .btn-login:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 20px rgba(102, 126, 234, 0.4);
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="login-container">
            <div class="card login-card">
                <div class="login-header">
                    <div class="icon-wrapper">
                        <i class="bi bi-shield-lock fs-1"></i>
                    </div>
                    <h3>เข้าสู่ระบบผู้ดูแล</h3>
                    <p class="mb-0 opacity-75"><?php echo APP_NAME; ?></p>
                </div>
                
                <div class="login-body">
                    <?php if ($error): ?>
                        <div class="alert alert-danger alert-dismissible fade show">
                            <i class="bi bi-exclamation-triangle-fill"></i> 
                            <?php echo htmlspecialchars($error); ?>
                            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                        </div>
                    <?php endif; ?>

                    <?php if ($success): ?>
                        <div class="alert alert-success alert-dismissible fade show">
                            <i class="bi bi-check-circle-fill"></i> 
                            <?php echo htmlspecialchars($success); ?>
                            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                        </div>
                    <?php endif; ?>

                    <form method="POST" action="">
                        <div class="mb-3">
                            <label class="form-label">
                                <i class="bi bi-person-circle"></i> ชื่อผู้ใช้
                            </label>
                            <input type="text" 
                                   class="form-control" 
                                   name="username" 
                                   value="<?php echo htmlspecialchars($_POST['username'] ?? ''); ?>"
                                   placeholder="กรอกชื่อผู้ใช้"
                                   required 
                                   autofocus>
                        </div>

                        <div class="mb-4">
                            <label class="form-label">
                                <i class="bi bi-key-fill"></i> รหัสผ่าน
                            </label>
                            <input type="password" 
                                   class="form-control" 
                                   name="password"
                                   placeholder="กรอกรหัสผ่าน" 
                                   required>
                        </div>

                        <button type="submit" class="btn btn-primary btn-login w-100">
                            <i class="bi bi-box-arrow-in-right"></i> เข้าสู่ระบบ
                        </button>
                    </form>
                </div>
            </div>

            <div class="text-center mt-3">
                <small class="text-white">
                    <i class="bi bi-shield-check"></i> ระบบสำหรับผู้ดูแลเท่านั้น
                </small>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>