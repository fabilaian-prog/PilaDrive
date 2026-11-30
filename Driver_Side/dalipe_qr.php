<?php
// Connect to DB
require_once("../Driver_Side/driverdb.php");
/** @var mysqli $conn */

$qr_content = "";
// Fetch Terminal (Dalipe) QR which uses ID 0
$stmt = $conn->prepare("SELECT qr_content FROM current_qr WHERE id = 0");
$stmt->execute();
$result = $stmt->get_result();
if ($row = $result->fetch_assoc()) {
    $qr_content = $row['qr_content'];
}
$stmt->close();

// --- AJAX Endpoint for Real-Time Updates ---
// If the page is called with ?ajax=1, it will just return the raw string and exit
if (isset($_GET['ajax']) && $_GET['ajax'] === '1') {
    echo $qr_content;
    exit;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dalipe Terminal QR Code</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;600;800;900&display=swap" rel="stylesheet">
    <script src="https://cdnjs.cloudflare.com/ajax/libs/qrcodejs/1.0.0/qrcode.min.js"></script>
    <style>
        body { font-family: 'Poppins', sans-serif; }
    </style>
</head>
<body class="bg-slate-100 flex items-center justify-center min-h-screen antialiased">
    <div class="bg-white p-10 rounded-2xl shadow-xl border border-slate-200 flex flex-col items-center">
        <h1 class="text-3xl font-black uppercase tracking-tight text-blue-600 mb-2">Dalipe Terminal</h1>
        <p class="text-xs font-bold text-slate-400 uppercase tracking-widest mb-8">Scan to Queue</p>
        
        <div id="dynamic-content" class="w-full flex flex-col items-center"></div>
    </div>

    <script>
        // Start with the content loaded by PHP on first load
        let currentQrText = "<?php echo addslashes($qr_content); ?>";
        const dynamicContent = document.getElementById("dynamic-content");

        // Function to render the UI based on the string
        function renderUI(qrText) {
            if (qrText.trim() !== "") {
                dynamicContent.innerHTML = `
                    <div id="qrcode" class="p-4 bg-white border-2 border-slate-100 rounded-xl mb-6 shadow-sm"></div>
                    <p class="text-sm font-semibold text-slate-500 text-center max-w-xs">
                        Please scan this QR Code using the PilaDrive website to enter the terminal queue.
                    </p>
                `;
                new QRCode(document.getElementById("qrcode"), {
                    text: qrText,
                    width: 300,
                    height: 300,
                    colorDark : "#0f172a", // slate-900
                    colorLight : "#ffffff",
                    correctLevel : QRCode.CorrectLevel.H
                });
            } else {
                // If it's blank/deleted, show the error box
                dynamicContent.innerHTML = `
                    <div class="p-8 bg-red-50 rounded-xl border border-red-200 text-center">
                        <p class="text-red-500 font-bold uppercase text-sm">QR Code Not Found</p>
                        <p class="text-xs text-red-400 mt-2">Please generate it in the Admin Dashboard first.</p>
                    </div>
                `;
            }
        }

        // Render immediately on load
        renderUI(currentQrText);

        // Real-Time Polling: Check the database every 3 seconds
        setInterval(() => {
            fetch('?ajax=1')
                .then(res => res.text())
                .then(newQrText => {
                    // Only update and re-draw if the admin actually changed the QR
                    if (newQrText !== currentQrText) {
                        currentQrText = newQrText;
                        renderUI(currentQrText);
                    }
                })
                .catch(err => console.error("Live Update Error:", err));
        }, 3000);
    </script>
</body>
</html>