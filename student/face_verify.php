<?php
session_start();
if (!isset($_SESSION['matric_number'])) {
    header("Location: ../login.php");
    exit();
}

$matric = $_SESSION['matric_number'];
$test_id = isset($_GET['test_id']) ? intval($_GET['test_id']) : 0;

// ✅ SET RULES AGREED WHEN THEY SUBMIT THE FORM
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['agreed'])) {
    $_SESSION['rules_agreed'][$test_id] = true;
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Face Verification</title>
<style>
body {
    font-family: "Segoe UI", sans-serif;
    background: linear-gradient(135deg, #0b8457, #1abc9c);
    display: flex;
    justify-content: center;
    align-items: center;
    min-height: 100vh;
    margin: 0;
    padding: 10px;
}

.card {
    background: #fff;
    padding: 20px;
    border-radius: 20px;
    width: 100%;
    max-width: 450px;
    text-align: center;
    box-shadow: 0 15px 40px rgba(0,0,0,0.2);
}

h2 { color: #0b8457; margin-bottom: 5px; }
p { color: #555; font-size: 14px; }

.video-wrapper {
    position: relative;
    width: 100%;
    padding-top: 125%; /* Maintain aspect ratio */
    margin: 20px 0;
}

video {
    position: absolute;
    top: 0; left: 0;
    width: 100%; height: 100%;
    object-fit: cover;
    border-radius: 50%; /* Make video itself oval */
    border: 3px dashed #0b8457; /* optional dashed guide */
}

button {
    margin-top: 20px;
    width: 100%;
    padding: 14px;
    border: none;
    border-radius: 12px;
    font-size: 16px;
    font-weight: bold;
    background: #0b8457;
    color: #fff;
    cursor: pointer;
    transition: 0.3s;
}

button:disabled { background: #aaa; cursor: not-allowed; }

.loader {
    margin: 20px auto;
    border: 5px solid #eee;
    border-top: 5px solid #0b8457;
    border-radius: 50%;
    width: 50px;
    height: 50px;
    animation: spin 1s linear infinite;
    display: none;
}

@keyframes spin { 0% { transform: rotate(0deg); } 100% { transform: rotate(360deg); } }

#status { margin-top: 15px; font-weight: 600; font-size: 15px; }
.success { color: #0b8457; }
.error { color: #e74c3c; }
.info { color: #555; }

.liveness-bar {
    width: 100%; height: 15px;
    background: #eee;
    border-radius: 8px;
    margin-top: 15px;
    overflow: hidden;
}
.liveness-progress {
    height: 100%; width: 0%;
    background: #0b8457;
    transition: width 0.2s;
}
</style>
</head>
<body>
<div class="card">
<h2>Face Verification</h2>
<p>Position your face inside the oval and blink or smile to continue</p>

<div class="video-wrapper">
    <video id="video" autoplay playsinline></video>
</div>

<canvas id="canvas" style="display:none;"></canvas>
<div class="loader" id="loader"></div>

<div class="liveness-bar">
    <div class="liveness-progress" id="livenessProgress"></div>
</div>

<button id="verifyBtn">Verify & Continue</button>
<div id="status" class="info"></div>
</div>

<script>
const video = document.getElementById("video");
const canvas = document.getElementById("canvas");
const statusText = document.getElementById("status");
const verifyBtn = document.getElementById("verifyBtn");
const loader = document.getElementById("loader");
const livenessProgress = document.getElementById("livenessProgress");

// Voice feedback
function speak(text) {
    if ('speechSynthesis' in window) {
        const msg = new SpeechSynthesisUtterance(text);
        msg.rate = 1; msg.pitch = 1;
        window.speechSynthesis.speak(msg);
    }
}

function setStatus(text, type="info") {
    statusText.className = type;
    statusText.innerText = text;
    speak(text);
}

// Start webcam
navigator.mediaDevices.getUserMedia({ video: { facingMode: "user" } })
.then(stream => video.srcObject = stream)
.catch(() => {
    setStatus("Camera access denied", "error");
    verifyBtn.disabled = true;
});

// Capture frames and verify
verifyBtn.onclick = async () => {
    verifyBtn.disabled = true;
    loader.style.display = "block";
    livenessProgress.style.width = "0%";
    setStatus("Capturing frames… blink or smile", "info");

    canvas.width = video.videoWidth;
    canvas.height = video.videoHeight;
    const ctx = canvas.getContext("2d");

    const frames = [];
    const numFrames = 10;
    const intervalMs = 250;

    for (let i = 0; i < numFrames; i++) {
        ctx.drawImage(video, 0, 0, canvas.width, canvas.height);
        frames.push(canvas.toDataURL("image/jpeg", 0.8));
        livenessProgress.style.width = `${((i+1)/numFrames)*100}%`;
        await new Promise(r => setTimeout(r, intervalMs));
    }

    try {
        const controller = new AbortController();
        const timeout = setTimeout(() => controller.abort(), 40000);

        const res = await fetch("face_verify_action.php", {
            method: "POST",
            headers: { "Content-Type": "application/json" },
            body: JSON.stringify({
                matric_number: "<?= $matric ?>",
                frames: frames,
                test_id: <?= $test_id ?>
            }),
            signal: controller.signal
        });

        clearTimeout(timeout);
        loader.style.display = "none";
        const data = await res.json();

        if (data.status === "MATCH" && data.liveness_score >= 0.5) {
            setStatus("Face verified successfully ✅", "success");
            livenessProgress.style.width = "100%";
            setTimeout(() => {
                window.location.href = "start_test.php?test_id=<?= $test_id ?>";
            }, 1200);
        } else if (data.status === "MATCH") {
            setStatus("Please blink or smile ⚠️", "error");
            verifyBtn.disabled = false;
            livenessProgress.style.width = `${Math.round(data.liveness_score*100)}%`;
        } else {
            setStatus("Face does not match ❌ Please try again", "error");
            verifyBtn.disabled = false;
        }

    } catch (err) {
        loader.style.display = "none";
        verifyBtn.disabled = false;
        if (err.name === "AbortError") setStatus("Verification timed out. Please try again.", "error");
        else { setStatus("Network or server error ❌", "error"); console.error(err); }
    }
};
</script>
</body>
</html>

