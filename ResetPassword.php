<?php
require_once __DIR__ . '/includes/auth.php';

// Validate the token from the e-mailed link (token is stored hashed).
$token = $_GET['token'] ?? '';
$valid = false;
if (preg_match('/^[a-f0-9]{64}$/', $token)) {
    $h = hash('sha256', $token);
    $s = $conn->prepare("SELECT 1 FROM password_resets WHERE token_hash = ? AND used_at IS NULL AND expires_at > NOW() LIMIT 1");
    $s->bind_param("s", $h);
    $s->execute();
    $valid = $s->get_result()->num_rows > 0;
    $s->close();
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <?php echo bc_csrf_meta(); ?>
    <meta charset="UTF-8">
    <meta name="referrer" content="no-referrer">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reset Password - BloodConnect</title>

    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: Arial, Helvetica, sans-serif;
        }

        body{
    color: var(--ink);
    line-height: 1.6;
    overflow-x: hidden;

    background:
        radial-gradient(circle at 10% 0%, rgba(224,48,47,.06) 0%, transparent 45%),
        radial-gradient(circle at 90% 15%, rgba(15,155,142,.05) 0%, transparent 40%),
        radial-gradient(circle at 50% 100%, rgba(244,163,64,.05) 0%, transparent 50%),
        linear-gradient(180deg, #fffaf7 0%, #f8f6f3 40%, #f4f2ef 100%);
    background-attachment: fixed;
}

        header {
            width: 100%;
            height: 80px;
            background: white;
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 0 8%;
            box-shadow: 0 2px 10px rgba(0,0,0,.1);
        }

        .logo h1 {
            color: #d92525;
            font-size: 30px;
        }

        .logo p {
            font-size: 20px;
        }

        nav a {
            text-decoration: none;
            color: black;
            margin-left: 40px;
            font-size: 15px;
            transition: .3s;
        }

        nav a:hover {
            color: #d92525;
        }

        .container {
            display: flex;
            justify-content: center;
            align-items: center;
            min-height: calc(100vh - 165px);
            padding: 25px;
        }

        .card {
            width: 500px;
            background: white;
            padding: 40px;
            border-radius: 18px;
            box-shadow: 0 10px 30px rgba(0,0,0,.12);
        }

        .card h2 {
            text-align: center;
            color: #d92525;
            font-size: 35px;
            margin-bottom: 10px;
        }

        .card p {
            text-align: center;
            color: #555;
            margin-bottom: 30px;
            font-size: 15px;
            line-height: 25px;
        }

        label {
            display: block;
            font-size: 15px;
            font-weight: bold;
            margin-bottom: 10px;
        }

        input {
            width: 100%;
            padding: 10px 16px;
            border: 1px solid #ccc;
            border-radius: 8px;
            font-size: 14px;
            margin-bottom: 25px;
            outline: none;
        }

        input:focus {
            border-color: #d92525;
        }

        button {
            width: 100%;
            padding: 10px 10px;
            background: #d92525;
            color: white;
            border: none;
            border-radius: 8px;
            font-size: 15px;
            cursor: pointer;
            transition: .3s;
        }

        button:hover {
            background: #b51d1d;
        }

        .message {
            margin-top: 20px;
            text-align: center;
            font-size: 15px;
            font-weight: bold;
        }

        .back {
            margin-top: 30px;
            text-align: center;
        }

        .back a {
            text-decoration: none;
            color: #d92525;
            font-size: 14px;
            font-weight: bold;
        }

        .back a:hover {
            text-decoration: underline;
        }

        footer {
            width: 100%;
            background: #d92525;
            color: white;
            text-align: center;
            padding: 18px;
            font-size: 15px;
        }

        @media(max-width:600px){

            header{
                flex-direction: column;
                height: auto;
                padding:20px;
            }

            nav{
                margin-top:15px;
            }

            .card{
                width:100%;
                padding:25px;
            }

            .card h2{
                font-size:38px;
            }

            .card p{
                font-size:17px;
            }

            .logo h1{
                font-size:34px;
            }

            .logo p{
                font-size:20px;
            }
        }

    </style>
</head>

<body>

    <header>

        <div class="logo">
            <h1>BloodConnect</h1>
            <p>Save a Life</p>
        </div>

        <nav>
            <a href="index.php">Home</a>
            <a href="Register.php">Register</a>
        </nav>

    </header>

    <div class="container">

        <div class="card">

            <h2>Reset Password</h2>

<?php if (!$valid): ?>

            <p>
                This reset link is invalid or has expired.
                Please request a new one.
            </p>

            <div class="back">
                <a href="Forgetpass.php">Request a new reset link</a>
            </div>

<?php else: ?>

            <p>
                Choose a new password for your account.
            </p>

            <form id="resetForm">

                <input type="hidden" id="token" value="<?php echo htmlspecialchars($token, ENT_QUOTES, 'UTF-8'); ?>">

                <label>New Password</label>
                <input type="password" id="password" placeholder="At least 6 characters" autocomplete="new-password">

                <label>Confirm Password</label>
                <input type="password" id="confirm" placeholder="Repeat the new password" autocomplete="new-password">

                <button type="submit">
                    Update Password
                </button>

            </form>

            <div class="message" id="message"></div>

            <div class="back">
                <a href="Login.php">&larr; Back to Login</a>
            </div>

<?php endif; ?>

        </div>

    </div>

    <footer>
        &copy; 2026 BloodConnect. All Rights Reserved.
    </footer>

<?php if ($valid): ?>
    <script>

        const form = document.getElementById("resetForm");
        const message = document.getElementById("message");

        form.addEventListener("submit", function(e){

            e.preventDefault();

            const password = document.getElementById("password").value;
            const confirmPw = document.getElementById("confirm").value;

            message.style.color = "red";

            if (password.length < 6) {
                message.innerHTML = "Password must be at least 6 characters.";
                return;
            }
            if (password !== confirmPw) {
                message.innerHTML = "Passwords do not match.";
                return;
            }

            const formData = new FormData();
            formData.append("token", document.getElementById("token").value);
            formData.append("password", password);
            formData.append("confirm", confirmPw);

            fetch("api/reset_password.php", { method: "POST", body: formData, credentials: "same-origin" })
                .then(function (res) { return res.json(); })
                .then(function (data) {
                    message.style.color = data.success ? "green" : "red";
                    message.innerHTML = data.message || "Something went wrong. Please try again.";
                    if (data.success) {
                        form.reset();
                        setTimeout(function () { window.location.href = data.redirect || "Login.php"; }, 1500);
                    }
                })
                .catch(function () {
                    message.style.color = "red";
                    message.innerHTML = "Server error. Please try again.";
                });

        });

    </script>
<?php endif; ?>

</body>

</html>
