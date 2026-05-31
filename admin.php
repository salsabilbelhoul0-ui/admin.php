<?php
session_start();
include 'db.php';

// 1. نظام التحقق من تسجيل الدخول (Username & Password)
if (isset($_POST['login'])) {
    $user = $_POST['username'];
    $pass = $_POST['password'];

    if ($user === 'basma2026' && $pass === 'basma123') {
        $_SESSION['admin_logged'] = true;
    } else {
        $error = "Incorrect Username or Password!";
    }
}

// زر تسجيل الخروج
if (isset($_GET['logout'])) {
    session_destroy();
    header("Location: " . $_SERVER['PHP_SELF']);
    exit();
}

// الكود يشتغل فقط إذا كان الآدمن مسجل دخول
if (isset($_SESSION['admin_logged'])):

    $scan_message = "";
    $scan_status_class = "hidden";

    // 2. منطق السكنر (Check-in Logic)
    if (isset($_POST['scan_code'])) {
        $code = strtoupper(trim($_POST['scan_code']));
        $check = $conn->query("SELECT * FROM participants WHERE id='$code'");
        if ($check->num_rows > 0) {
            $now = date("h:i A");
            $conn->query("UPDATE participants SET status='Checked In', checkInTime='$now' WHERE id='$code'");
            $scan_message = "ACCESS GRANTED: Check-in Successful!";
            $scan_status_class = "badge-success";
        } else {
            $scan_message = "ACCESS DENIED: Invalid Code!";
            $scan_status_class = "badge-warning";
        }
    }

    // 3. منطق التسجيل اليدوي من المكتب
    $show_success_msg = false;
    if (isset($_POST['manual_reg'])) {
        $m_name = $_POST['m_name'];
        $m_phone = $_POST['m_phone'];
        $m_email = $_POST['m_email'];
        $m_sector = $_POST['m_sector'];
        $m_company = $_POST['m_company'];
        $m_type = $_POST['m_type']; 
        $m_id = ($m_type == 'Exposant' ? "EXP-" : "ADM-") . rand(1000, 9999);
        $now = date("h:i A");
        
        $m_status = ($m_type == 'Exposant' ? "Pending" : "Checked In");
        
        if($conn->query("INSERT INTO participants (id, fullName, phone, email, sector, company, type, status, checkInTime) VALUES ('$m_id', '$m_name', '$m_phone', '$m_email', '$m_sector', '$m_company', '$m_type', '$m_status', '$now')")) {
            if($m_type == 'Exposant') {
                $show_success_msg = true;
            }
        }
    }

    // جلب الإحصائيات ديريكت
    $total = $conn->query("SELECT COUNT(*) as c FROM participants")->fetch_assoc()['c'];
    $in = $conn->query("SELECT COUNT(*) as c FROM participants WHERE status='Checked In'")->fetch_assoc()['c'];
    $pending = $conn->query("SELECT COUNT(*) as c FROM participants WHERE status='Pending'")->fetch_assoc()['c'];
    $exhibitors_count = $conn->query("SELECT COUNT(*) as c FROM participants WHERE type='Exposant'")->fetch_assoc()['c'];
    $visitors_count = $conn->query("SELECT COUNT(*) as c FROM participants WHERE type='Visitor' AND status='Checked In'")->fetch_assoc()['c'];

    // جلب القوائم للرسم البياني والجداول
    $exhibitors_list = $conn->query("SELECT * FROM participants WHERE type='Exposant' ORDER BY id DESC");
    $visitors_list = $conn->query("SELECT * FROM participants WHERE type='Visitor' AND status='Checked In' ORDER BY id DESC");

endif;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>BASMA — Admin Control Panel</title>
    <link rel="stylesheet" href="style.css">
    <script src="https://unpkg.com/html5-qrcode"></script>
    <style>
        :root { --primary: #534AB7; --primary-light: #EEEDFE; --dark: #2A2A35; --success: #28a745; --warning: #ffc107; }
        body { background: #F4F5FA; font-family: sans-serif; }
        
        /* ستايل صفحة تسجيل الدخول */
        .login-card { max-width: 400px; margin: 6rem auto; background: #fff; padding: 2.5rem; border-radius: 12px; box-shadow: 0 4px 15px rgba(0,0,0,0.05); border-top: 5px solid var(--primary); }
        .form-group { margin-bottom: 1.25rem; }
        .form-group label { display: block; margin-bottom: 6px; font-weight: bold; color: var(--dark); }
        .form-group input, .form-group select { width: 100%; padding: 12px; border: 1px solid #DDD; border-radius: 8px; box-sizing: border-box; }
        
        /* ستايل لوحة التحكم وباقي الأزرار */
        .section-toggle-btn { background: #333; color: white; padding: 12px 24px; border: none; border-radius: 8px; font-weight: bold; cursor: pointer; margin-right: 10px; }
        .section-toggle-btn:hover { background: var(--primary); }
        .tab-container { margin: 2rem 0; display: flex; gap: 10px; }
        .hidden { display: none !important; }
        .active-tab { background: var(--primary) !important; box-shadow: 0 4px 10px rgba(0,0,0,0.15); }
        .success-alert { background: var(--primary-light); color: var(--primary); padding: 15px; border-radius: 8px; border: 2px solid var(--primary); margin-bottom: 2rem; text-align: center; font-weight: bold; }
        .btn { background: var(--primary); color: white; border: none; width: 100%; padding: 12px; border-radius: 8px; font-weight: bold; cursor: pointer; }
    </style>
</head>
<body>

<?php if (!isset($_SESSION['admin_logged'])): ?>
    <div class="login-card">
        <div style="text-align: center; margin-bottom: 2rem;">
            <h2 style="color: var(--primary); margin:0;">BASMA Security</h2>
            <p style="color: #666; margin: 5px 0 0 0;">Authorized Personnel Only</p>
        </div>

        <?php if (isset($error)): ?>
            <div style="color: red; background: #FFEAEA; padding: 10px; border-radius: 6px; margin-bottom: 1rem; text-align: center; font-size: 0.9rem;"><?php echo $error; ?></div>
        <?php endif; ?>

        <form action="" method="POST">
            <div class="form-group">
                <label>Username</label>
                <input type="text" name="username" required placeholder="Enter username">
            </div>
            <div class="form-group">
                <label>Password</label>
                <input type="password" name="password" required placeholder="Enter password">
            </div>
            <button type="submit" name="login" class="btn">Login to Dashboard</button>
        </form>
    </div>

<?php else: ?>
    <div class="container" style="max-width: 1200px; margin: 2rem auto; padding: 0 1rem;">
        
        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 2rem;">
            <div>
                <h1 style="color: var(--primary); margin:0;">BASMA ADMIN BOARD</h1>
                <p style="color:#666; margin:5px 0 0 0;">Local XAMPP Database Management System</p>
            </div>
            <a href="?logout=1" style="background:#cc0000; color:white; padding:10px 20px; border-radius:8px; text-decoration:none; font-weight:bold; box-shadow: 0 4px 10px rgba(204,0,0,0.2);">Logout 🏃‍♂️</a>
        </div>

        <?php if ($show_success_msg): ?>
            <div class="success-alert">
                🎉 Exhibitor registered successfully! Application is currently marked as Pending.
            </div>
        <?php endif; ?>

        <div class="grid-5" style="margin-bottom: 2rem; display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 15px;">
            <div class="card" style="background:#fff; padding:1.5rem; text-align:center; border-radius:8px; box-shadow: 0 2px 8px rgba(0,0,0,0.05);"><h1><?php echo $total; ?></h1><p style="color:#666;">Total Registered</p></div>
            <div class="card" style="background:#fff; padding:1.5rem; text-align:center; border-radius:8px; box-shadow: 0 2px 8px rgba(0,0,0,0.05); border-bottom:4px solid var(--success);"><h1 style="color:var(--success);"><?php echo $in; ?></h1><p style="color:#666;">Checked In</p></div>
            <div class="card" style="background:#fff; padding:1.5rem; text-align:center; border-radius:8px; box-shadow: 0 2px 8px rgba(0,0,0,0.05); border-bottom:4px solid var(--warning);"><h1 style="color:var(--warning);"><?php echo $pending; ?></h1><p style="color:#666;">Pending Arrival</p></div>
            <div class="card" style="background:#fff; padding:1.5rem; text-align:center; border-radius:8px; box-shadow: 0 2px 8px rgba(0,0,0,0.05);"><h1><?php echo $exhibitors_count; ?></h1><p style="color:#666;">Exhibitors</p></div>
            <div class="card" style="background:#fff; padding:1.5rem; text-align:center; border-radius:8px; box-shadow: 0 2px 8px rgba(0,0,0,0.05);"><h1><?php echo $visitors_count; ?></h1><p style="color:#666;">Checked Visitors</p></div>
        </div>

        <div class="grid-2" style="display: grid; grid-template-columns: repeat(auto-fit, minmax(450px, 1fr)); gap: 20px;">
            <div class="card" style="background:#fff; padding:2rem; border-radius:12px; box-shadow: 0 4px 12px rgba(0,0,0,0.05);">
                <h3>+ Manual Desk Registration</h3>
                <form action="" method="POST" style="margin-top:1rem;">
                    <input type="hidden" name="manual_reg" value="1">
                    
                    <div class="form-group">
                        <select name="m_type" required style="border: 2px solid var(--primary); font-weight: bold;">
                            <option value="Visitor">Register as: VISITOR</option>
                            <option value="Exposant">Register as: EXHIBITOR</option>
                        </select>
                    </div>

                    <div class="form-group"><input type="text" name="m_name" required placeholder="Full Name / Responsible Name *"></div>
                    <div class="form-group"><input type="tel" name="m_phone" required placeholder="Phone Number *"></div>
                    <div class="form-group"><input type="email" name="m_email" required placeholder="Email Address *"></div>
                    
                    <div class="form-group">
                        <select name="m_sector" required>
                            <option value="">Choose Profession / Sector *</option>
                            <option value="Furniture Seller">Furniture & Decor Seller</option>
                            <option value="Construction & Masonry">Construction & Masonry</option>
                            <option value="House Painter">House Painter</option>
                            <option value="Interior Architect">Interior Architect</option>
                            <option value="Plumber & Electrician">Plumbing & Electricity</option>
                            <option value="Other">Other Profession</option>
                        </select>
                    </div>
                    
                    <div class="form-group">
                        <select name="m_company" required>
                            <option value="">Choose Company Type / Brand *</option>
                            <option value="Furniture Showroom">Furniture Showroom / Factory</option>
                            <option value="Hardware Store">Hardware & Tools Store</option>
                            <option value="Construction Materials">Construction Materials Company</option>
                            <option value="Design Agency">Design & Architecture Agency</option>
                            <option value="Freelancer / Independent">Independent (Freelancer)</option>
                        </select>
                    </div>
                    <button type="submit" class="btn">Submit Registration</button>
                </form>
            </div>

            <div class="card" style="background:#fff; padding:2rem; border-radius:12px; box-shadow: 0 4px 12px rgba(0,0,0,0.05); border: 2px solid var(--primary); text-align: center;">
                <h3>🛡️ Gate Reception Scanner Center</h3>
                <p style="color:#888; font-size:0.85rem; margin-bottom: 1rem;">Scan QR code using camera or enter manually</p>
                <div style="margin: 1rem 0;">
                    <div style="font-size: 3rem; color: var(--primary);">📷</div>
                    <button type="button" id="start-camera-btn" onclick="startScanner()" class="btn" style="background: #333; max-width: 180px; padding: 8px; margin-top: 5px;">Scan (Open Camera)</button>
                </div>

                <div id="reader" style="width: 100%; max-width: 300px; margin: 0 auto; border-radius: 8px; overflow: hidden; margin-bottom: 10px;" class="hidden"></div>

                <form action="" id="scan-form" method="POST" style="margin-top:1rem; display:flex; gap:10px;">
                    <input type="text" id="scan_code_input" name="scan_code" required placeholder="Enter Code Manually" style="text-transform:uppercase; font-family:monospace; font-weight:bold; padding:10px;">
                    <button type="submit" class="btn" style="width:auto; padding:0 25px; background:var(--success);">Verify</button>
                </form>
                
                <?php if ($scan_status_class !== "hidden"): ?>
                    <div style="margin-top:1rem; padding:10px; border-radius:8px; text-align:center;" class="<?php echo $scan_status_class; ?>">
                        <strong><?php echo $scan_message; ?></strong>
                    </div>
                <?php endif; ?>
            </div>
        </div>

        <div class="tab-container">
            <button id="btn-visitors" class="section-toggle-btn active-tab" onclick="toggleSection('visitors')">👥 Checked Visitors List</button>
            <button id="btn-exhibitors" class="section-toggle-btn" style="background: #333;" onclick="toggleSection('exhibitors')">🏢 Exhibitors List</button>
        </div>

        <div id="visitors-section" class="card" style="background:#fff; padding:2rem; border-radius:12px; box-shadow: 0 4px 12px rgba(0,0,0,0.05);">
            <h3>👥 Checked-In Visitors Database</h3>
            <p style="color:#666; font-size:0.85rem; margin-bottom:1rem;">Only showing visitors who successfully completed check-in / scan.</p>
            <div style="overflow-x: auto;">
                <table style="width:100%; border-collapse: collapse; text-align:left;">
                    <thead>
                        <tr style="background:#f8f9fa; border-bottom:2px solid #eee;">
                            <th style="padding:10px;">Code ID</th>
                            <th style="padding:10px;">Full Name</th>
                            <th style="padding:10px;">Phone</th>
                            <th style="padding:10px;">Email</th>
                            <th style="padding:10px;">Profession</th>
                            <th style="padding:10px;">Company Type</th>
                            <th style="padding:10px;">Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if($visitors_list->num_rows > 0): ?>
                            <?php while($row = $visitors_list->fetch_assoc()): ?>
                            <tr style="border-bottom:1px solid #eee;">
                                <td style="padding:10px;"><strong><?php echo $row['id']; ?></strong></td>
                                <td style="padding:10px;"><?php echo htmlspecialchars($row['fullName']); ?></td>
                                <td style="padding:10px;"><a href="tel:<?php echo $row['phone']; ?>" style="color:var(--primary); font-weight:bold; text-decoration:none;">📞 <?php echo htmlspecialchars($row['phone']); ?></a></td>
                                <td style="padding:10px;"><?php echo htmlspecialchars($row['email']); ?></td>
                                <td style="padding:10px;"><?php echo htmlspecialchars($row['sector']); ?></td>
                               <td style="padding:10px;"><?php echo htmlspecialchars($row['company']); ?></td>
                                <td style="padding:10px;"><span style="background:#d4edda; color:#155724; padding:4px 8px; border-radius:4px; font-size:0.85rem;"><?php echo $row['status']; ?></span></td>
                            </tr>
                            <?php endwhile; ?>
                        <?php else: ?>
                            <tr><td colspan="7" style="text-align:center; color:#999; padding:20px;">No checked-in visitors yet.</td></tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <div id="exhibitors-section" class="card hidden" style="background:#fff; padding:2rem; border-radius:12px; box-shadow: 0 4px 12px rgba(0,0,0,0.05); border-top: 5px solid var(--primary);">
            <h3>🏢 Registered Exhibitors Database (BASMA 2026)</h3>
            <p style="color:#666; font-size:0.85rem; margin-bottom:1rem;">Secure view for verified booth managers and brands.</p>
            <div style="overflow-x: auto;">
                <table style="width:100%; border-collapse: collapse; text-align:left;">
                    <thead>
                        <tr style="background:#f8f9fa; border-bottom:2px solid #eee;">
                            <th style="padding:10px;">Code ID</th>
                            <th style="padding:10px;">Company Name</th>
                            <th style="padding:10px;">Responsible Name</th>
                            <th style="padding:10px;">Phone Number</th>
                            <th style="padding:10px;">Email Address</th>
                            <th style="padding:10px;">Sector / Field</th>
                            <th style="padding:10px;">Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if($exhibitors_list->num_rows > 0): ?>
                            <?php while($row = $exhibitors_list->fetch_assoc()): ?>
                            <tr style="border-bottom:1px solid #eee;">
                                <td style="padding:10px;"><strong><?php echo $row['id']; ?></strong></td>
                                <td style="padding:10px;"><span style="color:var(--primary); font-weight:bold;"><?php echo htmlspecialchars($row['company']); ?></span></td>
                                <td style="padding:10px;"><?php echo htmlspecialchars($row['fullName']); ?></td>
                                <td style="padding:10px;"><a href="tel:<?php echo $row['phone']; ?>" style="color:#333; font-weight:600; text-decoration:none;">📞 <?php echo htmlspecialchars($row['phone']); ?></a></td>
                                <td style="padding:10px;"><?php echo htmlspecialchars($row['email']); ?></td>
                                <td style="padding:10px;"><?php echo htmlspecialchars($row['sector']); ?></td>
                                <td style="padding:10px;">
                                    <span style="padding:4px 8px; border-radius:4px; font-size:0.85rem; <?php echo $row['status'] == 'Checked In' ? 'background:#d4edda; color:#155724;' : 'background:#fff3cd; color:#856404;'; ?>">
                                        <?php echo $row['status']; ?>
                                    </span>
                                </td>
                            </tr>
                            <?php endwhile; ?>
                        <?php else: ?>
                            <tr><td colspan="7" style="text-align:center; color:#999; padding:20px;">No exhibitors found.</td></tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>

    </div>
     <script>
        // سكريبت فصل الشاشات الكلي
        function toggleSection(section) {
            document.getElementById('visitors-section').classList.add('hidden');
            document.getElementById('exhibitors-section').classList.add('hidden');
            document.getElementById('btn-visitors').classList.remove('active-tab');
            document.getElementById('btn-exhibitors').classList.remove('active-tab');
            
            if(section === 'visitors') {
                document.getElementById('visitors-section').classList.remove('hidden');
                document.getElementById('btn-visitors').classList.add('active-tab');
            } else if(section === 'exhibitors') {
                document.getElementById('exhibitors-section').classList.remove('hidden');
                document.getElementById('btn-exhibitors').classList.add('active-tab');
            }
        }

        // تشغيل كاميرا الاسكانر تلقائياً
        function startScanner() {
            document.getElementById('reader').classList.remove('hidden');
            const html5QrcodeScanner = new Html5Qrcode("reader");
            
            html5QrcodeScanner.start(
                { facingMode: "environment" },
                { fps: 10, qrbox: { width: 200, height: 200 } },
                (decodedText) => {
                    document.getElementById('scan_code_input').value = decodedText;
                    html5QrcodeScanner.stop().then(() => {
                        document.getElementById('reader').classList.add('hidden');
                        document.getElementById('scan-form').submit();
                    });
                },
                (errorMessage) => {}
            ).catch((err) => {
                alert("Camera permission error: " + err);
            });
        }
    </script>
<?php endif; ?>

</body>
</html>
