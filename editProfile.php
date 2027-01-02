<?php
require_once __DIR__ . '/includes/auth.php';
requireLogin();
$me = getCurrentUser($conn);
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <?php echo bc_csrf_meta(); ?>

    <meta charset="UTF-8">

    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>BloodConnect | Edit Profile</title>

    <link rel="stylesheet"
        href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.6.0/css/all.min.css">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Fraunces:opsz,wght@9..144,500;9..144,600;9..144,700&family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">

        <style>

/* ============================
   BloodConnect Design Tokens
   ============================ */
:root {
    --crimson: #c8102e;
    --crimson-dark: #8f0b21;
    --crimson-soft: #fdeceb;
    --ink: #23222a;
    --ink-soft: #6b6873;
    --paper: #faf6f3;
    --panel: #ffffff;
    --sand: #f3ece7;
    --mist: #e9e1db;
    --teal: #0e7c74;
    --teal-soft: #e6f3f1;

    --font-display: "Fraunces", Georgia, serif;
    --font-body: "Inter", Arial, Helvetica, sans-serif;

    --radius-lg: 20px;
    --radius-md: 14px;
    --radius-sm: 10px;

    --shadow-panel: 0 10px 30px -12px rgba(35, 34, 42, .12), 0 2px 8px rgba(35, 34, 42, .05);
    --shadow-soft: 0 4px 14px rgba(35, 34, 42, .06);
}

*{
    margin:0;
    padding:0;
    box-sizing:border-box;
    font-family: var(--font-body);
}

body{
    color:#333;
    background:
        radial-gradient(circle at 15% 10%, rgba(99,102,241,.09) 0%, transparent 40%),
        radial-gradient(circle at 85% 25%, rgba(20,184,166,.08) 0%, transparent 45%),
        radial-gradient(circle at 30% 90%, rgba(236,72,153,.06) 0%, transparent 50%),
        radial-gradient(circle at 90% 85%, rgba(251,191,36,.07) 0%, transparent 45%),
        linear-gradient(135deg, #f7f8fc 0%, #f2f4fa 50%, #eef1f8 100%);
    background-attachment: fixed;
}

.container{
    display:flex;
    min-height:100vh;
}

/* ============================
   Sidebar
   ============================ */
.sidebar {
    width: 270px;
    background: var(--panel);
    border-right: 1px solid var(--mist);
    position: fixed;
    top: 0;
    left: 0;
    height: 100vh;
    display: flex;
    flex-direction: column;
    justify-content: space-between;
    padding: 26px 22px;
    overflow-y: auto;
}

.logo {
    text-align: center;
    margin-bottom: 22px;
}

.logo h2 {
    font-family: var(--font-display);
    font-weight: 600;
    font-size: 24px;
    letter-spacing: .2px;
    color: var(--crimson);
    display: inline-flex;
    align-items: center;
    gap: 9px;
    margin-bottom: 4px;
}

.logo h2 i {
    font-size: 19px;
}

.logo p {
    color: var(--ink-soft);
    font-size: 12.5px;
    letter-spacing: .4px;
    text-transform: uppercase;
}

/* signature element: a quiet pulse line beneath the wordmark,
   standing in for BloodConnect's vitals / life-signal theme */
.pulse-divider {
    width: 100%;
    height: 22px;
    margin-top: 16px;
    opacity: .55;
}

.pulse-divider path {
    fill: none;
    stroke: var(--crimson);
    stroke-width: 1.6;
    stroke-linecap: round;
    stroke-linejoin: round;
    stroke-dasharray: 220;
    stroke-dashoffset: 220;
    animation: draw-pulse 1.6s ease-out forwards .2s;
}

@keyframes draw-pulse {
    to { stroke-dashoffset: 0; }
}

.sidebar ul{
    list-style:none;
}

.sidebar ul li{
    margin-bottom: 6px;
}


.sidebar ul li a {
    display: flex;
    align-items: center;
    gap: 14px;
    text-decoration: none;
    color: var(--ink-soft);
    font-size: 14.5px;
    font-weight: 500;
    padding: 13px 14px;
    border-radius: var(--radius-sm);
    transition: background .2s ease, color .2s ease;
}

.sidebar ul li a i {
    width: 18px;
    text-align: center;
    color: #c9c5c0;
    transition: color .2s ease;
}

.sidebar ul li a:hover {
    background: var(--crimson-soft);
    color: var(--crimson-dark);
}

.sidebar ul li a:hover i {
    color: var(--crimson);
}

.sidebar ul li.active a {
    background: var(--crimson);
    color: #fff;
    box-shadow: 0 6px 14px -6px rgba(200, 16, 46, .55);
}

.sidebar ul li.active a i {
    color: #fff;
}


#logoutBtn {
    margin-top: 24px;
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 10px;
    padding: 13px;
    border: 1px solid var(--mist);
    border-radius: var(--radius-sm);
    background: var(--panel);
    color: var(--ink);
    font-weight: 600;
    font-size: 14px;
    cursor: pointer;
    transition: all .2s ease;
}


#logoutBtn:hover {
    background: var(--crimson);
    border-color: var(--crimson);
    color: #fff;
}

/* ============================
   Main content
   ============================ */
.main-content{
    margin-left: 270px;
    width: calc(100% - 270px);
    padding:20px 35px;
}

header{
    height:70px;
    background:white;
    border-radius:15px;
    display:flex;
    justify-content:space-between;
    align-items:center;
    padding:0 25px;
    box-shadow:0 5px 15px rgba(0,0,0,.08);
}


.header-left{
    display:flex;
    align-items:center;
    gap:20px;
}


.header-left h1 {
    font-family: var(--font-display);
    font-weight: 600;
    font-size:28px;
    letter-spacing: .2px;
}


#menuBtn {
    display: none;
    border: 1px solid var(--mist);
    background: var(--panel);
    width: 40px;
    height: 40px;
    border-radius: var(--radius-sm);
    font-size: 17px;
    color: var(--ink);
    cursor: pointer;
}


.header-right{
    display:flex;
    align-items:center;
    gap:22px;
}


.header-right i{
    font-size:20px;
    color:#555;
    cursor:pointer;
}


.header-right img{
    width:45px;
    height:45px;
    border-radius:50%;
    object-fit:cover;
    border:2px solid #ff304f;
}

.cover-section{
    margin-top:25px;
    height:260px;
    position:relative;
    overflow:hidden;
    border-radius:18px;
}


.cover-section img{
    width:100%;
    height:100%;
    object-fit:cover;
}


.cover-overlay{
    position:absolute;
    bottom:20px;
    right:25px;
}


.cover-overlay label{
    background:#ffffff;
    padding:12px 18px;
    border-radius:10px;
    cursor:pointer;
    font-weight:bold;
    color:#333;
}


.cover-overlay i{
    margin-right:8px;
    color:#ff304f;
}


#coverImage{
    display:none;
}

.profile-preview{
    background:white;
    margin-top:25px;
    padding:25px;
    border-radius:18px;
    display:flex;
    align-items:center;
    gap:30px;
    box-shadow:0 5px 15px rgba(0,0,0,.08);
}


.profile-image{
    position:relative;
}


.profile-image img{
    width:130px;
    height:130px;
    border-radius:50%;
    object-fit:cover;
    border:5px solid #ff304f;
}


.profile-image label{
    position:absolute;
    bottom:8px;
    right:8px;
    background:#ff304f;
    color:white;
    width:35px;
    height:35px;
    border-radius:50%;
    display:flex;
    align-items:center;
    justify-content:center;
    cursor:pointer;
}


#profileImage{
    display:none;
}


.profile-details h2{
    font-size:28px;
    margin-bottom:8px;
}


.profile-details p{
    color:#666;
    margin-bottom:15px;
}


.profile-badges{
    display:flex;
    gap:12px;
    flex-wrap:wrap;
}


.profile-badges span{
    background:#ffe5ea;
    color:#d90429;
    padding:7px 15px;
    border-radius:20px;
    font-size:14px;
    font-weight:bold;
}

.section-title{
    margin:35px 0 20px;
}


.section-title h2{
    font-size:28px;
    color:rgb(14,3,77);
}


.section-title p{
    margin-top:8px;
    color:#666;
}

.form-section{
    background:white;
    padding:30px;
    border-radius:18px;
    box-shadow:0 5px 15px rgba(0,0,0,.08);
}


.form-grid{
    display:grid;
    grid-template-columns:repeat(2,1fr);
    gap:25px;
}


.input-group{
    display:flex;
    flex-direction:column;
    gap:8px;
}


.input-group label{
    font-weight:bold;
    color:#333;
    font-size:16px;
}


.input-group input,
.input-group select,
.input-group textarea{

    padding:13px 15px;
    border:1px solid #ddd;
    border-radius:10px;
    outline:none;
    font-size:15px;
    transition:.3s;
}


.input-group input:focus,
.input-group select:focus,
.input-group textarea:focus{

    border-color:#ff304f;
    box-shadow:0 0 5px rgba(255,48,79,.3);

}


.input-group textarea{
    resize:none;
}


.full-width{
    margin-top:25px;
}



.sub-heading{
    margin:35px 0 20px;
    color:rgb(14,3,77);
    font-size:22px;
    border-left:5px solid #ff304f;
    padding-left:12px;
}

.checkbox-group{

    display:flex;
    flex-wrap:wrap;
    gap:25px;
    margin-top:15px;

}


.checkbox-group label{

    background:#f7f7f7;
    padding:12px 18px;
    border-radius:10px;
    cursor:pointer;
}


.checkbox-group input{

    margin-right:8px;

}

.donate-toggle-box{

    display:flex;
    align-items:center;
    gap:12px;
    margin-top:20px;
    padding:16px 20px;
    background:#fff0f2;
    border:1px solid #ffccd5;
    border-radius:10px;

}

.donate-toggle-box input{

    width:20px;
    height:20px;
    cursor:pointer;

}

.donate-toggle-box label{

    cursor:pointer;
    font-weight:bold;
    color:#333;

}

.donate-toggle-box p{

    color:#777;
    font-size:13.5px;
    font-weight:normal;
    margin-top:4px;

}

.button-group{

    margin-top:40px;
    display:flex;
    gap:15px;

}


.button-group button{

    padding:13px 25px;
    border:none;
    border-radius:10px;
    font-size:16px;
    cursor:pointer;
    display:flex;
    align-items:center;
    gap:8px;
    transition:.3s;

}


#saveChanges{

    background:#ff304f;
    color:white;

}


#saveChanges:hover{

    background:#d90429;

}


#resetForm{

    background:#eee;
    color:#333;

}


#resetForm:hover{

    background:#ddd;

}


#cancelChanges{

    background:rgb(14,3,77);
    color:white;

}


#cancelChanges:hover{

    background:rgb(60,45,131);

}

.account-info{

    background:white;
    margin-top:30px;
    padding:30px;
    border-radius:18px;
    box-shadow:0 5px 15px rgba(0,0,0,.08);

}


.account-info h2{

    color:rgb(14,3,77);
    margin-bottom:25px;
    font-size:24px;

}


.info-grid{

    display:grid;
    grid-template-columns:repeat(4,1fr);
    gap:20px;

}


.info-grid div{

    background:#f8f8ff;
    padding:20px;
    border-radius:12px;
    text-align:center;

}


.info-grid strong{

    display:block;
    color:#555;
    margin-bottom:10px;

}


.info-grid p{

    font-size:24px;
    font-weight:bold;
    color:#ff304f;

}

.danger-zone{

    margin-top:30px;
    background:#fff0f2;
    border:1px solid #ffccd5;
    padding:30px;
    border-radius:18px;

}


.danger-zone h2{

    color:#d90429;
    margin-bottom:10px;

}


.danger-zone p{

    color:#666;
    margin-bottom:20px;

}


#deleteAccount{

    background:#d90429;
    color:white;
    border:none;
    padding:13px 25px;
    border-radius:10px;
    font-size:16px;
    cursor:pointer;
    display:flex;
    align-items:center;
    gap:10px;
    transition:.3s;

}


#deleteAccount:hover{

    background:#a30020;

}

footer{

    margin-top:40px;
    background:rgb(14,3,77);
    color:white;
    text-align:center;
    padding:25px;
    border-radius:18px 18px 0 0;

}


footer h3{

    font-size:25px;
    margin-bottom:10px;

}


footer p{

    color:#ddd;
    margin:8px 0;
    font-size:15px;

}


@media(max-width:1100px){

    .form-grid{

        grid-template-columns:1fr;

    }


    .info-grid{

        grid-template-columns:repeat(2,1fr);

    }

}



@media(max-width:900px){


    .sidebar{

        left: -270px;
        transition: left .3s ease;
        z-index: 999;
        box-shadow: var(--shadow-panel);

    }


    .sidebar.show{

        left: 0;

    }


    #menuBtn{

        display: block;

    }


    .main-content{

        margin-left:0;
        width:100%;
        padding:15px;

    }


    header{

        padding:0 15px;

    }


    .profile-preview{

        flex-direction:column;
        text-align:center;

    }


    .profile-badges{

        justify-content:center;

    }


}



@media(max-width:600px){


    .header-left h1{

        font-size:22px;

    }


    .header-right i{

        display:none;

    }


    .form-section{

        padding:20px;

    }


    .info-grid{

        grid-template-columns:1fr;

    }


    .button-group{

        flex-direction:column;

    }


    .button-group button{

        justify-content:center;

    }


    .checkbox-group{

        flex-direction:column;

    }


}
        </style>

</head>

<body>

<div class="container">

    <aside class="sidebar">

        <div class="logo">

            <h2>

                <i class="fa-solid fa-droplet"></i>

                BloodConnect

            </h2>

            <p>Save Lives Together</p>

            <svg class="pulse-divider" viewBox="0 0 260 22" preserveAspectRatio="none" aria-hidden="true">
                <path d="M0 11 H90 L102 2 L114 20 L126 6 L136 11 H260" />
            </svg>

        </div>

        <ul>

            <li>

                <a href="home.php">

                    <i class="fa-solid fa-house"></i>

                    Home

                </a>

            </li>

            <li class="active">

                <a href="profile.php">

                    <i class="fa-solid fa-user"></i>

                    Profile

                </a>

            </li>

            <li>

                <a href="createpost.php">

                    <i class="fa-solid fa-square-plus"></i>

                    Create Post

                </a>

            </li>

            <li>

                <a href="donors.php">

                    <i class="fa-solid fa-users"></i>

                    Donors

                </a>

            </li>

            <li>

                <a href="blood-requests.php">

                    <i class="fa-solid fa-tint"></i>

                    Blood Requests

                </a>

            </li>

            <li>

                <a href="emergency-requests.php">

                    <i class="fa-solid fa-triangle-exclamation"></i>

                    Emergency

                </a>

            </li>

            <li>

                <a href="Chat.php">

                    <i class="fa-solid fa-comments"></i>

                    Messages

                </a>

            </li>

            <li>

                <a href="Settings.php">

                    <i class="fa-solid fa-gear"></i>

                    Settings

                </a>

            </li>

        </ul>

        <button id="logoutBtn">

            <i class="fa-solid fa-right-from-bracket"></i>

            Logout

        </button>

    </aside>

    <main class="main-content">

        <header>

            <div class="header-left">

                <button id="menuBtn">

                    <i class="fa-solid fa-bars"></i>

                </button>

                <h1>Edit Profile</h1>

            </div>

            <div class="header-right">

                <i class="fa-regular fa-bell"></i>

                <i class="fa-regular fa-envelope"></i>

                <img
                    src="images/user.png"
                    id="headerPhoto"
                    alt="Profile">

            </div>

        </header>

        <section class="cover-section">

            <img
                src="images/cover.jpg"
                id="coverPreview"
                alt="Cover">

            <div class="cover-overlay">

                <label for="coverImage">

                    <i class="fa-solid fa-camera"></i>

                    Change Cover

                </label>

                <input
                    type="file"
                    id="coverImage"
                    accept="image/*">

            </div>

        </section>

        <section class="profile-preview">

            <div class="profile-image">

                <img
                    src="images/user.png"
                    id="profilePreview"
                    alt="Profile">

                <label for="profileImage">

                    <i class="fa-solid fa-camera"></i>

                </label>

                <input
                    type="file"
                    id="profileImage"
                    accept="image/*">

            </div>

            <div class="profile-details">

                <h2 id="previewName">

                    User Name

                </h2>

                <p id="previewEmail">

                    example@email.com

                </p>

                <div class="profile-badges">

                    <span id="previewBlood">

                        O+

                    </span>

                    <span>

                        Verified Donor

                    </span>

                    <span>

                        Reliability 98%

                    </span>

                </div>

            </div>

        </section>

        <section class="section-title">

            <h2>

                Personal Information

            </h2>

            <p>

                Update your account information below.
                Changes will automatically appear on your
                Home page, Profile page and future posts.

            </p>

        </section>

        <section class="form-section">

            <form id="editProfileForm">

                <div class="form-grid">

                    <div class="input-group">

                        <label>

                            Full Name

                        </label>

                        <input
                            type="text"
                            id="fullName"
                            placeholder="Enter your full name">

                    </div>

                    <div class="input-group">

                        <label>

                            Email Address

                        </label>

                        <input
                            type="email"
                            id="email"
                            placeholder="Enter your email">

                    </div>

                    <div class="input-group">

                        <label>

                            Phone Number

                        </label>

                        <input
                            type="text"
                            id="phone"
                            placeholder="01XXXXXXXXX">

                    </div>

                    <div class="input-group">

                        <label>

                            Blood Group

                        </label>

                        <select id="bloodGroup">

                            <option value="">Select Blood Group</option>

                            <option>A+</option>
                            <option>A-</option>
                            <option>B+</option>
                            <option>B-</option>
                            <option>AB+</option>
                            <option>AB-</option>
                            <option>O+</option>
                            <option>O-</option>

                        </select>

                    </div>

                    <div class="input-group">

                        <label>

                            Date of Birth

                        </label>

                        <input
                            type="date"
                            id="dob">

                    </div>

                    <div class="input-group">

                        <label>

                            Gender

                        </label>

                        <select id="gender">

                            <option value="">Select Gender</option>

                            <option>Male</option>

                            <option>Female</option>

                            <option>Other</option>

                        </select>

                    </div>

                </div>

                <h2 class="sub-heading">

                    Contact Information

                </h2>

                <div class="form-grid">

                    <div class="input-group">

                        <label>

                            City

                        </label>

                        <input
                            type="text"
                            id="city"
                            placeholder="Enter your city">

                    </div>

                    <div class="input-group">

                        <label>

                            District

                        </label>

                        <input
                            type="text"
                            id="district"
                            placeholder="Enter your district">

                    </div>

                    <div class="input-group">

                        <label>

                            Postal Code

                        </label>

                        <input
                            type="text"
                            id="postalCode"
                            placeholder="Postal Code">

                    </div>

                    <div class="input-group">

                        <label>

                            Country

                        </label>

                        <input
                            type="text"
                            id="country"
                            placeholder="Bangladesh">

                    </div>

                </div>

                <div class="input-group full-width">

                    <label>

                        Full Address

                    </label>

                    <textarea
                        id="address"
                        rows="4"
                        placeholder="Enter your complete address"></textarea>

                </div>

                <h2 class="sub-heading">

                    Donation Information

                </h2>

                <div class="form-grid">

                    <div class="input-group">

                        <label>

                            Weight (kg)

                        </label>

                        <input
                            type="number"
                            id="weight"
                            placeholder="Weight">

                    </div>

                    <div class="input-group">

                        <label>

                            Last Donation Date

                        </label>

                        <input
                            type="date"
                            id="lastDonation">

                    </div>

                    <div class="input-group">

                        <label>

                            Availability

                        </label>

                        <select id="availability">

                            <option>Available</option>

                            <option>Busy</option>

                            <option>Unavailable</option>

                        </select>

                    </div>

                    <div class="input-group">

                        <label>

                            Emergency Contact

                        </label>

                        <input
                            type="text"
                            id="emergencyContact"
                            placeholder="Emergency Phone">

                    </div>

                </div>

                <h2 class="sub-heading">

                    About You

                </h2>

                <div class="input-group full-width">

                    <label>

                        Bio

                    </label>

                    <textarea
                        id="bio"
                        rows="5"
                        placeholder="Write something about yourself..."></textarea>

                </div>

                <div class="donate-toggle-box">

                    <input
                        type="checkbox"
                        id="availableToDonate">

                    <div>
                        <label for="availableToDonate">Available to Donate</label>
                        <p>Tick this to list yourself on the Donors page so others can find and contact you.</p>
                    </div>

                </div>

                <h2 class="sub-heading">

                    Social Links

                </h2>

                <div class="form-grid">

                    <div class="input-group">

                        <label>

                            Facebook

                        </label>

                        <input
                            type="url"
                            id="facebook"
                            placeholder="Facebook Profile URL">

                    </div>

                    <div class="input-group">

                        <label>

                            LinkedIn

                        </label>

                        <input
                            type="url"
                            id="linkedin"
                            placeholder="LinkedIn Profile URL">

                    </div>

                    <div class="input-group">

                        <label>

                            Instagram

                        </label>

                        <input
                            type="url"
                            id="instagram"
                            placeholder="Instagram Profile URL">

                    </div>

                    <div class="input-group">

                        <label>

                            Website

                        </label>

                        <input
                            type="url"
                            id="website"
                            placeholder="Personal Website">

                    </div>

                </div>

                <h2 class="sub-heading">

                    Notification Settings

                </h2>

                <div class="checkbox-group">

                    <label>

                        <input
                            type="checkbox"
                            id="emailNotification"
                            checked>

                        Email Notifications

                    </label>

                    <label>

                        <input
                            type="checkbox"
                            id="smsNotification">

                        SMS Notifications

                    </label>

                    <label>

                        <input
                            type="checkbox"
                            id="emergencyNotification"
                            checked>

                        Emergency Alerts

                    </label>

                </div>

                <h2 class="sub-heading">

                    Privacy

                </h2>

                <div class="checkbox-group">

                    <label>

                        <input
                            type="checkbox"
                            id="showEmail">

                        Show Email Publicly

                    </label>

                    <label>

                        <input
                            type="checkbox"
                            id="showPhone">

                        Show Phone Number

                    </label>

                    <label>

                        <input
                            type="checkbox"
                            id="showLocation"
                            checked>

                        Show Location

                    </label>

                </div>

                <div class="button-group">

                    <button
                        type="submit"
                        id="saveChanges">

                        <i class="fa-solid fa-floppy-disk"></i>

                        Save Changes

                    </button>

                    <button
                        type="reset"
                        id="resetForm">

                        <i class="fa-solid fa-arrow-rotate-left"></i>

                        Reset

                    </button>

                    <button
                        type="button"
                        id="cancelChanges"
                        onclick="window.location.href='profile.php'">

                        <i class="fa-solid fa-xmark"></i>

                        Cancel

                    </button>

                </div>

            </form>

        </section>

        <section class="account-info">

            <h2>

                Account Information

            </h2>

            <div class="info-grid">

                <div>

                    <strong>Member Since</strong>

                    <p id="memberSinceInfo">July 2026</p>

                </div>

                <div>

                    <strong>Donor Reliability</strong>

                    <p id="reliabilityInfo">98%</p>

                </div>

                <div>

                    <strong>Total Donations</strong>

                    <p id="totalDonationsInfo">18</p>

                </div>

                <div>

                    <strong>Lives Saved</strong>

                    <p id="livesSavedInfo">42</p>

                </div>

            </div>

        </section>

        <section class="danger-zone">

            <h2>

                Danger Zone

            </h2>

            <p>

                These actions are permanent. Proceed carefully.

            </p>

            <button id="deleteAccount">

                <i class="fa-solid fa-trash"></i>

                Delete Account

            </button>

        </section>

        <footer>

            <h3>

                BloodConnect

            </h3>

            <p>

                Keep your profile updated so hospitals and donors
                can contact you quickly during emergencies.

            </p>

            <p>

                © 2026 BloodConnect. All Rights Reserved.

            </p>

        </footer>

    </main>

</div>

<?php
// live count of this user's donations (same numbers as the profile and settings pages)
$dq = $conn->prepare("SELECT COUNT(*) FROM donations WHERE user_id = ?");
$dq->bind_param("i", $_SESSION['user_id']);
$dq->execute();
$myDonations = (int)$dq->get_result()->fetch_row()[0];
?>
<script type="application/json" id="userData">
<?php echo json_encode([
    "fullName" => $me['name'], "email" => $me['email'], "phone" => $me['phone'],
    "bloodGroup" => $me['blood_group'], "dob" => $me['dob'], "gender" => $me['gender'],
    "city" => $me['division'], "district" => $me['district'], "postalCode" => $me['postal_code'],
    "country" => $me['country'], "address" => $me['address'], "weight" => $me['weight'],
    "lastDonation" => $me['last_donation'], "availability" => $me['availability'],
    "emergencyContact" => $me['emergency_contact'], "bio" => $me['bio'],
    "facebook" => $me['facebook'], "linkedin" => $me['linkedin'], "instagram" => $me['instagram'],
    "website" => $me['website'], "profileImage" => $me['photo'], "coverImage" => $me['cover_image'],
    "emailNotification" => (bool)$me['email_notification'], "smsNotification" => (bool)$me['sms_notification'],
    "emergencyNotification" => (bool)$me['emergency_notification'], "showEmail" => (bool)$me['show_email'],
    "showPhone" => (bool)$me['show_phone'], "showLocation" => (bool)$me['show_location'],
    "availableToDonate" => (bool)($me['available_to_donate'] ?? false),
    "memberSince" => date("F Y", strtotime($me['created_at'])), "reliability" => $me['reliability'],
    "totalDonations" => (string)$myDonations, "livesSaved" => (string)($myDonations * 3)
]); ?>
</script>

<script>
document.addEventListener("DOMContentLoaded", () => {

    const STORAGE_KEY = "currentUser";

    const form = document.getElementById("editProfileForm");

    const profileImageInput = document.getElementById("profileImage");
    const coverImageInput = document.getElementById("coverImage");

    const profilePreview = document.getElementById("profilePreview");
    const headerPhoto = document.getElementById("headerPhoto");
    const coverPreview = document.getElementById("coverPreview");

    const previewName = document.getElementById("previewName");
    const previewEmail = document.getElementById("previewEmail");
    const previewBlood = document.getElementById("previewBlood");

    const memberSinceInfo = document.getElementById("memberSinceInfo");
    const reliabilityInfo = document.getElementById("reliabilityInfo");
    const totalDonationsInfo = document.getElementById("totalDonationsInfo");
    const livesSavedInfo = document.getElementById("livesSavedInfo");

    const fields = [
        "fullName", "email", "phone", "bloodGroup", "dob", "gender",
        "city", "district", "postalCode", "country", "address", "weight",
        "lastDonation", "availability", "emergencyContact", "bio",
        "facebook", "linkedin", "instagram", "website"
    ];

    let user = JSON.parse(document.getElementById("userData").textContent);
    const originalEmail = user.email || "";

    function compressImage(file, maxWidth, maxHeight, quality) {
        return new Promise((resolve, reject) => {

            const reader = new FileReader();

            reader.onload = e => {

                const img = new Image();

                img.onload = () => {

                    let { width, height } = img;

                    if (width > maxWidth) {
                        height = Math.round(height * (maxWidth / width));
                        width = maxWidth;
                    }

                    if (height > maxHeight) {
                        width = Math.round(width * (maxHeight / height));
                        height = maxHeight;
                    }

                    const canvas = document.createElement("canvas");
                    canvas.width = width;
                    canvas.height = height;

                    const ctx = canvas.getContext("2d");
                    ctx.drawImage(img, 0, 0, width, height);

                    resolve(canvas.toDataURL("image/jpeg", quality));

                };

                img.onerror = reject;
                img.src = e.target.result;

            };

            reader.onerror = reject;
            reader.readAsDataURL(file);

        });
    }

    function loadProfile() {

        fields.forEach(id => {
            const input = document.getElementById(id);
            if (input && user[id] !== undefined) {
                input.value = user[id];
            }
        });

        if (!user.fullName && user.name) {
            const fullNameEl = document.getElementById("fullName");
            if (fullNameEl) fullNameEl.value = user.name;
        }

        if (!user.city && !user.district && user.location) {
            const parts = user.location.split(",").map(p => p.trim());
            const cityEl = document.getElementById("city");
            const districtEl = document.getElementById("district");
            if (cityEl && parts[0]) cityEl.value = parts[0];
            if (districtEl && parts[1]) districtEl.value = parts[1];
        }

        const photo = user.profileImage || user.photo;

        if (photo) {
            if (profilePreview) profilePreview.src = photo;
            if (headerPhoto) headerPhoto.src = photo;
        }

        const cover = user.coverImage;

        if (cover && coverPreview) {
            coverPreview.src = cover;
        }

        const checkboxIds = [
            "emailNotification", "smsNotification", "emergencyNotification",
            "showEmail", "showPhone", "showLocation"
        ];

        checkboxIds.forEach(id => {
            const el = document.getElementById(id);
            if (el && user[id] !== undefined) {
                el.checked = user[id];
            }
        });

        const availableToDonateEl = document.getElementById("availableToDonate");
        if (availableToDonateEl) {
            availableToDonateEl.checked = !!user.availableToDonate;
        }

        if (memberSinceInfo) memberSinceInfo.textContent = user.memberSince || "July 2026";
        if (reliabilityInfo) reliabilityInfo.textContent = user.reliability || "98%";
        if (totalDonationsInfo) totalDonationsInfo.textContent = user.totalDonations || "0";
        if (livesSavedInfo) livesSavedInfo.textContent = user.livesSaved || "0";

        updatePreview();

    }

    function updatePreview() {

        const fullNameEl = document.getElementById("fullName");
        const emailEl = document.getElementById("email");
        const bloodEl = document.getElementById("bloodGroup");

        if (previewName) {
            previewName.textContent = (fullNameEl && fullNameEl.value) || "User Name";
        }

        if (previewEmail) {
            previewEmail.textContent = (emailEl && emailEl.value) || "example@email.com";
        }

        if (previewBlood) {
            previewBlood.textContent = (bloodEl && bloodEl.value) || "O+";
        }

    }

    fields.forEach(id => {
        const input = document.getElementById(id);
        if (!input) return;
        input.addEventListener("input", updatePreview);
        input.addEventListener("change", updatePreview);
    });

    if (profileImageInput) {
        profileImageInput.addEventListener("change", async function () {

            const file = this.files[0];
            if (!file) return;

            try {
                const compressed = await compressImage(file, 400, 400, 0.7);

                if (profilePreview) profilePreview.src = compressed;
                if (headerPhoto) headerPhoto.src = compressed;

                user.profileImage = compressed;

            } catch (err) {
                alert("Could not process that image. Try a different one.");
            }

        });
    }

    if (coverImageInput) {
        coverImageInput.addEventListener("change", async function () {

            const file = this.files[0];
            if (!file) return;

            try {
                const compressed = await compressImage(file, 1000, 400, 0.6);

                if (coverPreview) coverPreview.src = compressed;

                user.coverImage = compressed;

            } catch (err) {
                alert("Could not process that image. Try a different one.");
            }

        });
    }

    if (form) {
        form.addEventListener("submit", function (e) {

            e.preventDefault();

            fields.forEach(id => {
                const input = document.getElementById(id);
                if (input) {
                    user[id] = input.value.trim();
                }
            });

            user.name = user.fullName;
            user.photo = user.profileImage || user.photo || "";
            user.location = [user.city, user.district, user.country]
                .filter(Boolean)
                .join(", ");

            const checkboxIds = [
                "emailNotification", "smsNotification", "emergencyNotification",
                "showEmail", "showPhone", "showLocation"
            ];

            checkboxIds.forEach(id => {
                const el = document.getElementById(id);
                if (el) user[id] = el.checked;
            });

            const availableToDonateEl = document.getElementById("availableToDonate");
            user.availableToDonate = availableToDonateEl ? availableToDonateEl.checked : false;

            user.memberSince = user.memberSince || "July 2026";
            user.reliability = user.reliability || "98%";
            user.totalDonations = user.totalDonations || "0";
            user.livesSaved = user.livesSaved || "0";

            const formData = new FormData();
            fields.forEach(id => formData.append(id, user[id] ?? ""));

            checkboxIds.forEach(id => {
                if (user[id]) formData.append(id, "1");
            });

            if (user.availableToDonate) formData.append("availableToDonate", "1");

            if (user.profileImage) formData.append("profileImage", user.profileImage);
            if (user.coverImage) formData.append("coverImage", user.coverImage);

            fetch("api/profile_full_update.php", { method: "POST", body: formData, credentials: "same-origin" })
                .then(function (res) { return res.json(); })
                .then(function (data) {
                    if (data.success) {
                        alert("Profile updated successfully!");
                        window.location.href = "profile.php";
                    } else {
                        alert(data.message || "Could not update your profile.");
                    }
                })
                .catch(function () {
                    alert("Server error. Could not update your profile.");
                });

        });
    }

    const resetBtn = document.getElementById("resetForm");
    if (resetBtn) {
        resetBtn.addEventListener("click", () => {
            setTimeout(loadProfile, 100);
        });
    }

    const deleteBtn = document.getElementById("deleteAccount");
    if (deleteBtn) {
        deleteBtn.addEventListener("click", () => {
            if (confirm("Delete your account permanently?")) {

                fetch("api/account_delete.php", { method: "POST", credentials: "same-origin" })
                    .then(function (res) { return res.json(); })
                    .then(function (data) {
                        if (data.success) {
                            alert("Account deleted.");
                            window.location.href = "Register.php";
                        } else {
                            alert("Could not delete the account. Please try again.");
                        }
                    });
            }
        });
    }

    const logoutBtn = document.getElementById("logoutBtn");
    if (logoutBtn) {
        logoutBtn.addEventListener("click", () => {
            if (confirm("Are you sure you want to logout?")) {
                fetch("api/logout.php", { method: "POST", credentials: "same-origin" }).then(function () {
                    window.location.href = "Login.php";
                });
            }
        });
    }

    const menuBtn = document.getElementById("menuBtn");
    const sidebar = document.querySelector(".sidebar");

    if (menuBtn && sidebar) {
        menuBtn.addEventListener("click", () => {
            sidebar.classList.toggle("show");
        });
    }

    document.addEventListener("click", function (e) {
        if (
            sidebar &&
            menuBtn &&
            window.innerWidth < 900 &&
            !sidebar.contains(e.target) &&
            !menuBtn.contains(e.target)
        ) {
            sidebar.classList.remove("show");
        }
    });

    const phoneEl = document.getElementById("phone");
    if (phoneEl) {
        phoneEl.addEventListener("input", function () {
            this.value = this.value.replace(/\D/g, "");
        });
    }

    const weightEl = document.getElementById("weight");
    if (weightEl) {
        weightEl.addEventListener("input", function () {
            if (this.value < 0) this.value = "";
        });
    }

    const today = new Date().toISOString().split("T")[0];
    const dobEl = document.getElementById("dob");
    const lastDonationEl = document.getElementById("lastDonation");

    if (dobEl) dobEl.max = today;
    if (lastDonationEl) lastDonationEl.max = today;

    loadProfile();

});
</script>

</body>

</html>