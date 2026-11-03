<?php
require_once 'session_check.php';
requireLogin(['user']);

require_once 'db.php';
$donation_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$user_id = $_SESSION['user_id'];

$stmt = $db->prepare("
    SELECT d.*, u.name as center_name 
    FROM donations d 
    JOIN users u ON d.center_id = u.id 
    WHERE d.id = ? AND d.user_id = ? AND d.status = 'completed'
");
$stmt->bind_param("ii", $donation_id, $user_id);
$stmt->execute();
$res = $stmt->get_result();

if ($res->num_rows === 0) {
    die("Certificate not found or unauthorized access.");
}

$donation = $res->fetch_assoc();
$certIdFormatted = 'BS-2026-DON-' . str_pad($donation['id'], 6, '0', STR_PAD_LEFT);
$verifyUrl = (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? "https" : "http") . "://" . ($_SERVER['HTTP_HOST'] ?? 'localhost') . dirname($_SERVER['REQUEST_URI']) . "/verify.php?cert=" . $certIdFormatted;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Blood Donation Certificate - <?php echo htmlspecialchars($donation['name']); ?></title>
    <link href="https://fonts.googleapis.com/css2?family=Dancing+Script:wght@700&family=Inter:wght@400;600;700;800&display=swap" rel="stylesheet">
    <script src="https://cdnjs.cloudflare.com/ajax/libs/qrcodejs/1.0.0/qrcode.min.js"></script>
    <style>
        * { box-sizing: border-box; }
        body {
            margin: 0;
            padding: 20px;
            background: #f6f4f0;
            display: flex;
            justify-content: center;
            align-items: center;
            min-height: 100vh;
            font-family: 'Inter', sans-serif;
            -webkit-print-color-adjust: exact;
            print-color-adjust: exact;
        }
        .cert-container {
            width: 1050px;
            height: 742px; /* A4 Landscape */
            background: #fffefa;
            padding: 30px;
            box-shadow: 0 10px 30px rgba(0,0,0,0.1);
            position: relative;
        }
        .cert-border {
            border: 4px solid #9c3444;
            height: 100%;
            padding: 30px 40px;
            text-align: center;
            position: relative;
            background: #fffefa;
            border-radius: 8px;
            display: flex;
            flex-direction: column;
            justify-content: space-between;
        }
        .cert-border::before {
            content: '';
            position: absolute;
            top: 4px; left: 4px; right: 4px; bottom: 4px;
            border: 1px solid #c9a76e;
            border-radius: 4px;
            pointer-events: none;
        }
        .cert-header {
            position: relative;
        }
        .cert-badge-top {
            position: absolute;
            right: 0;
            top: 0;
            text-align: right;
            font-size: 0.75rem;
            color: #7d3540;
            font-weight: 700;
            letter-spacing: 0.5px;
        }
        .logo {
            font-size: 2.8rem;
            margin-bottom: 4px;
        }
        h1 {
            font-family: 'Dancing Script', cursive;
            font-size: 4rem;
            color: #202b29;
            margin: 4px 0 10px;
        }
        h2 {
            font-size: 1.35rem;
            color: #9c3444;
            text-transform: uppercase;
            letter-spacing: 4px;
            margin: 0;
        }
        p {
            font-size: 1.15rem;
            color: #52615d;
            line-height: 1.6;
            margin: 6px 0;
        }
        .donor-name {
            font-family: 'Dancing Script', cursive;
            font-size: 3.2rem;
            color: #9c3444;
            border-bottom: 2px solid #e8e3db;
            display: inline-block;
            padding: 0 40px;
            margin: 10px 0 15px 0;
        }
        .cert-details {
            display: flex;
            justify-content: center;
            gap: 60px;
            margin: 15px 0;
            font-size: 1.05rem;
        }
        .detail-item span {
            font-size: 0.85rem;
            text-transform: uppercase;
            letter-spacing: 1px;
            color: #7b8b87;
        }
        .detail-item strong {
            display: block;
            color: #202b29;
            font-size: 1.25rem;
            margin-top: 4px;
        }
        .cert-footer-row {
            display: flex;
            justify-content: space-between;
            align-items: flex-end;
            padding-top: 15px;
            border-top: 1px solid #f0eae1;
        }
        .signature {
            border-top: 1px solid #9ca3af;
            padding-top: 8px;
            width: 200px;
            color: #52615d;
            font-weight: 600;
            font-size: 0.9rem;
            text-align: center;
        }
        .qr-section {
            display: flex;
            align-items: center;
            gap: 12px;
            text-align: left;
        }
        #qrcode {
            width: 68px;
            height: 68px;
            padding: 3px;
            background: white;
            border: 1px solid #ded8ce;
            border-radius: 6px;
        }
        .qr-text {
            font-size: 0.72rem;
            color: #64748b;
            line-height: 1.35;
        }
        .qr-text strong {
            display: block;
            color: #0f172a;
            font-size: 0.78rem;
        }
        
        .print-btn {
            position: fixed;
            bottom: 30px;
            right: 30px;
            background: #202b29;
            color: white;
            border: none;
            padding: 15px 30px;
            border-radius: 30px;
            font-size: 1.1rem;
            font-weight: bold;
            cursor: pointer;
            box-shadow: 0 4px 12px rgba(0,0,0,0.2);
            transition: 0.2s;
            z-index: 100;
        }
        .print-btn:hover {
            background: #111918;
            transform: translateY(-2px);
        }
        @media print {
            @page { size: landscape; margin: 0; }
            body { background: white; padding: 0; }
            .cert-container { box-shadow: none; width: 100%; height: 100vh; padding: 20px; margin: 0; }
            .print-btn { display: none; }
        }
        @media screen {
            body {
                background:
                    radial-gradient(ellipse at 8% 7%, rgba(222, 54, 77, 0.16), transparent 34rem),
                    radial-gradient(ellipse at 92% 70%, rgba(180, 111, 92, 0.1), transparent 36rem),
                    linear-gradient(145deg, #f7f2f2, #ece9e9);
            }
            .cert-container {
                border: 1px solid rgba(255, 255, 255, 0.84);
                background: rgba(255, 255, 255, 0.52);
                box-shadow: 0 24px 64px rgba(76, 43, 47, 0.12), inset 0 1px 0 rgba(255, 255, 255, 0.96);
                backdrop-filter: blur(24px) saturate(145%);
                -webkit-backdrop-filter: blur(24px) saturate(145%);
            }
            .cert-border {
                border-color: rgba(191, 32, 59, 0.72);
                background: linear-gradient(145deg, rgba(255, 255, 255, 0.78), rgba(255, 255, 255, 0.52));
            }
            .print-btn {
                border: 1px solid rgba(255, 255, 255, 0.8);
                background:
                    linear-gradient(155deg, rgba(255, 255, 255, 0.44), rgba(255, 255, 255, 0.04) 40%, rgba(84, 5, 25, 0.22)),
                    linear-gradient(120deg, rgba(228, 48, 73, 0.9), rgba(188, 24, 53, 0.9) 58%, rgba(137, 18, 44, 0.92));
                box-shadow: 0 9px 24px rgba(144, 24, 47, 0.23), inset 0 1px 0 rgba(255, 255, 255, 0.78);
                backdrop-filter: blur(18px) saturate(155%);
                -webkit-backdrop-filter: blur(18px) saturate(155%);
            }
        }
    </style>
</head>
<body>

    <div class="cert-container">
        <div class="cert-border">
            <div class="cert-header">
                <div class="cert-badge-top">
                    ID: <strong><?php echo htmlspecialchars($certIdFormatted); ?></strong><br>
                    <span style="color:#10b981;">● Officially Authenticated</span>
                </div>
                <div class="logo">🩸</div>
                <h2>Certificate of Appreciation</h2>
                <h1>Proud Blood Donor</h1>
            </div>
            
            <div>
                <p>This certificate is proudly presented to</p>
                <div class="donor-name"><?php echo htmlspecialchars($donation['name']); ?></div>
                
                <p>For their noble and life-saving contribution of <strong><?php echo $donation['units']; ?> Unit(s)</strong> of <strong><?php echo htmlspecialchars($donation['blood_type']); ?></strong> blood.<br>Your generosity brings hope, healing, and life to patients across our healthcare network.</p>
            </div>
            
            <div class="cert-details">
                <div class="detail-item">
                    <span>Donated At</span>
                    <strong><?php echo htmlspecialchars($donation['center_name']); ?></strong>
                </div>
                <div class="detail-item">
                    <span>Date of Donation</span>
                    <strong><?php echo date('F d, Y', strtotime($donation['created_at'])); ?></strong>
                </div>
                <div class="detail-item">
                    <span>Blood Group</span>
                    <strong style="color: #9c3444;"><?php echo htmlspecialchars($donation['blood_type']); ?></strong>
                </div>
            </div>

            <div class="cert-footer-row">
                <div class="signature">
                    Authorized Medical Officer<br>
                    <span style="font-size:0.75rem; color:#888;"><?php echo htmlspecialchars($donation['center_name']); ?></span>
                </div>

                <div class="qr-section">
                    <div id="qrcode"></div>
                    <div class="qr-text">
                        <strong>SCAN TO VERIFY</strong>
                        ID: <?php echo htmlspecialchars($certIdFormatted); ?><br>
                        bloodsync.verify/online
                    </div>
                </div>

                <div class="signature">
                    BloodSync Registrar<br>
                    <span style="font-size:0.75rem; color:#888;">Central Health Registry</span>
                </div>
            </div>
        </div>
    </div>

    <button class="print-btn" onclick="window.print()">🖨️ Print / Save as PDF</button>

    <script>
        // Render QR Code linking directly to verify.php
        try {
            if (typeof QRCode !== 'undefined') {
                new QRCode(document.getElementById("qrcode"), {
                    text: <?php echo json_encode($verifyUrl); ?>,
                    width: 62,
                    height: 62,
                    colorDark: "#202b29",
                    colorLight: "#ffffff",
                    correctLevel: QRCode.CorrectLevel.M
                });
            }
        } catch (e) {
            console.warn("QR code render fallback active", e);
        }

        // Trigger print dialog automatically when page loads
        window.onload = function() {
            setTimeout(() => {
                window.print();
            }, 600);
        };
    </script>
</body>
</html>
