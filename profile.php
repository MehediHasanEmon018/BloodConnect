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

    <title>BloodConnect | Profile</title>

    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.6.0/css/all.min.css">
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

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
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

        .container {
            display: flex;
            min-height: 100vh;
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

        .sidebar ul {
            list-style: none;
        }

        .sidebar ul li {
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
        .main-content {
            margin-left: 270px;
            width: calc(100% - 270px);
            padding: 30px;
        }

        header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 25px;
        }

        .header-left {
            display: flex;
            align-items: center;
            gap: 20px;
        }

        #menuBtn {
            display: none;
            border: none;
            background: var(--panel);
            border: 1px solid var(--mist);
            width: 40px;
            height: 40px;
            border-radius: var(--radius-sm);
            font-size: 17px;
            color: var(--ink);
            cursor: pointer;
        }

        .header-left h1 {
            font-family: var(--font-display);
            font-weight: 600;
            font-size: 30px;
            letter-spacing: .2px;
        }

        .header-right {
            display: flex;
            align-items: center;
            gap: 20px;
        }

        .header-right i {
            font-size: 22px;
            cursor: pointer;
        }

        .header-right img {
            width: 48px;
            height: 48px;
            border-radius: 50%;
            object-fit: cover;
        }

        .cover {
            width: 100%;
            height: 260px;
            overflow: hidden;
            border-radius: 15px;
            margin-bottom: 80px;
        }

        .cover img {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }

        .profile-card {
            background: #fff;
            border-radius: 15px;
            padding: 30px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            box-shadow: 0 4px 12px rgba(0, 0, 0, .08);
            margin-top: -120px;
            position: relative;
            margin-bottom: 35px;
        }

        .profile-left img {
            width: 150px;
            height: 150px;
            border-radius: 50%;
            border: 6px solid #fff;
            object-fit: cover;
            box-shadow: 0 4px 15px rgba(0, 0, 0, .15);
        }
.profile-middle {
            flex: 1;
            margin-left: 30px;
        }
        .profile-middle h2 {
            font-size: 30px;
            color: #d62828;
            margin-bottom: 10px;
        }

        .profile-middle p {
            color: #666;
            margin-bottom: 18px;
        }

        .badges {
            display: flex;
            gap: 12px;
            flex-wrap: wrap;
        }

        .badges span {
            background: #ffe5e5;
            color: #d62828;
            padding: 8px 15px;
            border-radius: 25px;
            font-size: 14px;
            font-weight: bold;
        }

        .profile-right button {
            padding: 14px 28px;
            border: none;
            border-radius: 8px;
            background: #d62828;
            color: #fff;
            cursor: pointer;
            transition: .3s;
        }

        .profile-right button:hover {
            background: #b91d1d;
        }

        .donor-toggle-card {
            background: #fff;
            padding: 22px 30px;
            border-radius: 15px;
            box-shadow: 0 4px 12px rgba(0, 0, 0, .08);
            margin-bottom: 35px;
            display: flex;
            align-items: center;
            gap: 16px;
        }

        .donor-toggle-card input[type="checkbox"] {
            width: 24px;
            height: 24px;
            cursor: pointer;
            accent-color: #d62828;
        }

        .donor-toggle-card label {
            cursor: pointer;
            font-weight: bold;
            color: #333;
            font-size: 16px;
        }

        .donor-toggle-card span {
            color: #888;
            font-size: 13.5px;
            margin-left: auto;
        }

        .about-card {
            background: #fff;
            padding: 30px;
            border-radius: 15px;
            box-shadow: 0 4px 12px rgba(0, 0, 0, .08);
            margin-bottom: 35px;
        }

        .about-card h2 {
            color: #d62828;
            margin-bottom: 25px;
        }

        .about-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));
            gap: 25px;
        }

        .about-grid div {
            background: #fafafa;
            padding: 18px;
            border-radius: 10px;
            transition: .3s;
        }

        .about-grid div:hover {
            background: #ffeaea;
        }

        .about-grid strong {
            display: block;
            margin-bottom: 8px;
            color: #d62828;
        }

        .about-grid p {
    color: #666;
    word-break: break-word;
    overflow-wrap: break-word;
}

        .stats-section {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));
            gap: 20px;
            margin-bottom: 35px;
        }

        .stat-card {
            background: #fff;
            padding: 30px;
            text-align: center;
            border-radius: 15px;
            box-shadow: 0 4px 12px rgba(0, 0, 0, .08);
            transition: .3s;
        }

        .stat-card:hover {
            transform: translateY(-6px);
        }

        .stat-card h2 {
            font-size: 38px;
            color: #d62828;
            margin-bottom: 10px;
        }

        .stat-card p {
            color: #666;
            font-size: 15px;
        }

        .create-post-card {
            background: #fff;
            padding: 30px;
            border-radius: 15px;
            box-shadow: 0 4px 12px rgba(0, 0, 0, .08);
            margin-bottom: 35px;
        }

        .create-post-card h2 {
            color: #d62828;
            margin-bottom: 25px;
        }

        #createPostForm,
        #postForm {
            display: flex;
            flex-direction: column;
        }

        #createPostForm textarea,
        #postForm textarea {
            width: 100%;
            min-height: 150px;
            resize: vertical;
            padding: 18px;
            border: 1px solid #ddd;
            border-radius: 10px;
            outline: none;
            font-size: 15px;
            margin-bottom: 20px;
        }

        #createPostForm textarea:focus,
        #postForm textarea:focus {
            border-color: #d62828;
        }

        .upload-area {
            display: flex;
            align-items: center;
            justify-content: space-between;
            flex-wrap: wrap;
            gap: 15px;
            margin-bottom: 25px;
        }

        .upload-area label {
            background: #d62828;
            color: #fff;
            padding: 12px 22px;
            border-radius: 8px;
            cursor: pointer;
            transition: .3s;
        }

        .upload-area label:hover {
            background: #b91d1d;
        }

        .upload-area input {
            display: none;
        }

        #imageName {
            color: #666;
            font-size: 14px;
        }

        .post-buttons {
            display: flex;
            gap: 15px;
        }

        #publishPost,
        #clearPost {
            padding: 13px 28px;
            border: none;
            border-radius: 8px;
            cursor: pointer;
            transition: .3s;
            font-size: 15px;
        }

        #publishPost {
            background: #d62828;
            color: #fff;
        }

        #publishPost:hover {
            background: #b91d1d;
        }

        #clearPost {
            background: #ececec;
        }

        #clearPost:hover {
            background: #d9d9d9;
        }

        .timeline {
            background: #fff;
            padding: 30px;
            border-radius: 15px;
            box-shadow: 0 4px 12px rgba(0, 0, 0, .08);
            margin-bottom: 35px;
        }

        .timeline-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 25px;
        }

        .timeline-header h2 {
            color: #d62828;
        }

        #refreshTimeline {
            border: none;
            background: #d62828;
            color: #fff;
            padding: 12px 22px;
            border-radius: 8px;
            cursor: pointer;
        }

        #timelineContainer {
            display: flex;
            flex-direction: column;
            gap: 25px;
        }

        .empty-post {
            text-align: center;
            padding: 50px 20px;
            color: #777;
        }

        .empty-post i {
            font-size: 60px;
            color: #d62828;
            margin-bottom: 20px;
        }

        .empty-post h3 {
            margin-bottom: 12px;
        }

        .post-card {
            background: #fafafa;
            border-radius: 12px;
            padding: 20px;
            border: 1px solid #eee;
        }

        .post-header {
            display: flex;
            align-items: center;
            gap: 15px;
            margin-bottom: 15px;
        }

        .post-header img {
            width: 55px;
            height: 55px;
            border-radius: 50%;
            object-fit: cover;
        }

        .post-user h4 {
            margin-bottom: 5px;
        }

        .post-user span {
            color: #888;
            font-size: 13px;
        }

        .post-content p {
            line-height: 1.7;
            margin-bottom: 15px;
        }

        .post-content img {
            width: 100%;
            max-height: 450px;
            object-fit: cover;
            border-radius: 10px;
        }

        .post-footer {
            display: flex;
            justify-content: space-between;
            margin-top: 18px;
            border-top: 1px solid #ddd;
            padding-top: 15px;
        }

        .post-footer button {
            background: none;
            border: none;
            cursor: pointer;
            color: #555;
            font-size: 15px;
        }

        .post-footer button:hover {
            color: #d62828;
        }

        .post-footer button.liked {
            color: #d62828;
        }

        .post-badges {
            display: flex;
            flex-wrap: wrap;
            gap: 8px;
            margin-bottom: 12px;
        }

        .badge {
            display: inline-block;
            padding: 4px 10px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: bold;
        }

        .badge-available {
            background: #e6f7ec;
            color: #27ae60;
        }

        .badge-request {
            background: #fdeaea;
            color: #d62828;
        }

        .badge-update {
            background: #eef2ff;
            color: #4f5bd5;
        }

        .badge-emergency {
            background: #d62828;
            color: #fff;
        }

        .badge-bloodgroup {
            background: #2c2c2c;
            color: #fff;
        }

        .post-details {
            display: flex;
            flex-wrap: wrap;
            gap: 6px 18px;
            background: #f2f2f2;
            border-radius: 8px;
            padding: 10px 14px;
            margin-bottom: 12px;
        }

        .post-detail-item {
            font-size: 13.5px;
            color: #444;
        }

        .post-detail-item i {
            color: #d62828;
            margin-right: 5px;
            width: 14px;
            text-align: center;
        }

        .post-comments {
            display: none;
            margin-top: 15px;
            padding-top: 15px;
            border-top: 1px solid #ddd;
        }

        .post-comments.open {
            display: block;
        }

        .comment-list {
            max-height: 220px;
            overflow-y: auto;
            margin-bottom: 12px;
        }

        .comment-item {
            display: flex;
            gap: 10px;
            margin-bottom: 10px;
        }

        .comment-item img {
            width: 32px;
            height: 32px;
            border-radius: 50%;
            object-fit: cover;
            flex-shrink: 0;
        }

        .comment-item-body {
            background: #f2f2f2;
            border-radius: 10px;
            padding: 6px 12px;
            flex: 1;
        }

        .comment-item-body h5 {
            font-size: 13px;
            margin-bottom: 2px;
        }

        .comment-item-body p {
            font-size: 13.5px;
            margin: 0;
            line-height: 1.5;
        }

        .comment-empty {
            font-size: 13px;
            color: #888;
            margin-bottom: 12px;
        }

        .comment-input-row {
            display: flex;
            gap: 10px;
        }

        .comment-input-row input {
            flex: 1;
            padding: 8px 12px;
            border-radius: 20px;
            border: 1px solid #ddd;
            font-size: 13.5px;
        }

        .comment-input-row button {
            background: #d62828;
            color: #fff;
            border: none;
            padding: 8px 16px;
            border-radius: 20px;
            cursor: pointer;
            font-size: 13.5px;
        }

        .suggested-donors {
            background: #fff;
            padding: 30px;
            border-radius: 15px;
            box-shadow: 0 4px 12px rgba(0, 0, 0, .08);
            margin-bottom: 35px;
        }

        .suggested-donors h2 {
            color: #d62828;
            margin-bottom: 25px;
        }

        .donor-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));
            gap: 20px;
        }

        .donor-card {
            text-align: center;
            background: #fafafa;
            border-radius: 12px;
            padding: 25px;
            transition: .3s;
        }

        .donor-card:hover {
            transform: translateY(-5px);
        }

        .donor-card img {
            width: 90px;
            height: 90px;
            border-radius: 50%;
            object-fit: cover;
            margin-bottom: 15px;
        }

        .donor-card h3 {
            margin-bottom: 8px;
        }

        .donor-card p {
            color: #d62828;
            font-weight: bold;
            margin-bottom: 15px;
        }

        .donor-card button {
            border: none;
            background: #d62828;
            color: #fff;
            padding: 10px 20px;
            border-radius: 8px;
            cursor: pointer;
            transition: .3s;
        }

        .donor-card button:hover {
            background: #b91d1d;
        }

        .activity-section {
            background: #fff;
            padding: 30px;
            border-radius: 15px;
            box-shadow: 0 4px 12px rgba(0, 0, 0, .08);
            margin-bottom: 35px;
        }

        .activity-section h2 {
            color: #d62828;
            margin-bottom: 25px;
        }

        .activity-list {
            display: flex;
            flex-direction: column;
            gap: 18px;
        }

        .activity-item {
            display: grid;
            grid-template-columns: 60px 1fr auto;
            gap: 20px;
            align-items: center;
            background: #fafafa;
            padding: 20px;
            border-radius: 12px;
            transition: .3s;
        }

        .activity-item:hover {
            background: #ffecec;
        }

        .activity-item i {
            width: 55px;
            height: 55px;
            display: flex;
            align-items: center;
            justify-content: center;
            border-radius: 50%;
            background: #d62828;
            color: #fff;
            font-size: 22px;
        }

        .activity-item h4 {
            margin-bottom: 6px;
        }

        .activity-item p {
            color: #666;
        }

        .activity-item span {
            color: #999;
            font-size: 14px;
        }

        .history-section {
            background: #fff;
            padding: 30px;
            border-radius: 15px;
            box-shadow: 0 4px 12px rgba(0, 0, 0, .08);
            margin-bottom: 35px;
        }

        .history-section h2 {
            color: #d62828;
            margin-bottom: 25px;
        }

        .history-section table {
            width: 100%;
            border-collapse: collapse;
        }

        .history-section th {
            background: #d62828;
            color: #fff;
            padding: 15px;
            text-align: left;
        }

        .history-section td {
            padding: 15px;
            border-bottom: 1px solid #eee;
        }

        .history-section tbody tr:hover {
            background: #fafafa;
        }

        .modal {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(0, 0, 0, .55);
            justify-content: center;
            align-items: center;
            z-index: 1000;
        }

        .modal-content {
            background: #fff;
            width: 500px;
            max-width: 95%;
            border-radius: 15px;
            padding: 35px;
            position: relative;
            animation: popup .3s ease;
        }

        .edit-profile-btn {
            display: inline-flex;
            align-items: center;
            gap: 10px;
            padding: 14px 28px;
            background: #d62828;
            color: #fff;
            text-decoration: none;
            border-radius: 8px;
            transition: .3s;
        }

        .edit-profile-btn:hover {
            background: #b91d1d;
        }

        @keyframes popup {

            from {
                transform: scale(.8);
                opacity: 0;
            }

            to {
                transform: scale(1);
                opacity: 1;
            }

        }

        .closeModal {
            position: absolute;
            top: 15px;
            right: 20px;
            font-size: 30px;
            cursor: pointer;
        }

        .modal-content h2 {
            color: #d62828;
            margin-bottom: 25px;
        }

        .modal-content p {
    word-break: break-word;
    overflow-wrap: break-word;
} 

        .modal-content form {
            display: flex;
            flex-direction: column;
            gap: 18px;
        }

        .modal-content input,
        .modal-content select {
            padding: 14px;
            border: 1px solid #ddd;
            border-radius: 8px;
            outline: none;
        }

        .modal-content input:focus,
        .modal-content select:focus {
            border-color: #d62828;
        }

        .modal-content button {
            padding: 14px;
            border: none;
            border-radius: 8px;
            background: #d62828;
            color: #fff;
            cursor: pointer;
            transition: .3s;
        }

        .modal-content button:hover {
            background: #b91d1d;
        }

        footer {
            background: #d62828;
            color: #fff;
            padding: 35px;
            text-align: center;
            border-radius: 15px;
            margin-top: 20px;
        }

        footer h3 {
            margin-bottom: 12px;
        }

        footer p {
            margin: 8px 0;
        }

        ::-webkit-scrollbar {
            width: 8px;
        }

        ::-webkit-scrollbar-thumb {
            background: #d62828;
            border-radius: 20px;
        }

        ::-webkit-scrollbar-track {
            background: #f1f1f1;
        }

        @media(max-width:1100px) {

            .profile-card {
                flex-direction: column;
                text-align: center;
                gap: 25px;
            }

            .profile-middle {
                margin-left: 0;
            }

            .activity-item {
                grid-template-columns: 1fr;
                text-align: center;
            }

        }

        @media(max-width:900px) {

            .sidebar {
                left: -270px;
                transition: left .3s ease;
                z-index: 999;
                box-shadow: var(--shadow-panel);
            }

            .sidebar.show {
                left: 0;
            }

            .main-content {
                width: 100%;
                margin-left: 0;
            }

            #menuBtn {
                display: block;
            }

            header {
                flex-direction: column;
                gap: 20px;
                align-items: flex-start;
            }

            .timeline-header {
                flex-direction: column;
                gap: 15px;
            }

        }

        @media(max-width:768px) {

            .stats-section,
            .about-grid,
            .donor-grid {
                grid-template-columns: 1fr;
            }

            .upload-area {
                flex-direction: column;
                align-items: flex-start;
            }

            .post-buttons {
                flex-direction: column;
            }

            .post-footer {
                flex-direction: column;
                gap: 15px;
            }

            .history-section {
                overflow-x: auto;
            }

            .history-section table {
                min-width: 650px;
            }

        }

        @media(max-width:500px) {

            .cover {
                height: 180px;
            }

            .profile-left img {
                width: 120px;
                height: 120px;
            }

            .profile-middle h2 {
                font-size: 24px;
            }

            .header-right {
                display: none;
            }

            .donor-toggle-card {
                flex-wrap: wrap;
            }

            .donor-toggle-card span {
                margin-left: 0;
                width: 100%;
            }

        }

        .post-card,
        .stat-card,
        .donor-card,
        .activity-item,
        .about-grid div {
            animation: fadeUp .5s ease;
        }

        @keyframes fadeUp {

            from {
                opacity: 0;
                transform: translateY(20px);
            }

            to {
                opacity: 1;
                transform: translateY(0);
            }

        }
    </style>

</head>

<body>

    <div class="container">

        <aside class="sidebar">

            <div>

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

            </div>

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

                    <h1>Profile Dashboard</h1>

                </div>

                <div class="header-right">

                    <img src="images/user.png" id="headerPhoto" alt="Profile">

                </div>

            </header>

            <section class="cover">
                <img src="images/cover.jpg" alt="Cover" id="coverPhoto">
            </section>

            <section class="profile-card">

                <div class="profile-left">

                    <img src="images/user.png" id="profilePhoto" alt="Profile">

                </div>

                <div class="profile-middle">

                    <h2 id="profileName">

                        User Name

                    </h2>

                    <p id="profileEmail">

                        example@email.com

                    </p>

                    <div class="badges">

                        <span id="bloodGroup">

                            O+

                        </span>

                       

                    </div>

                </div>

                <div class="profile-right">
                    <a href="editProfile.php" class="edit-profile-btn">
                        <i class="fa-solid fa-pen"></i>
                        Edit Profile
                    </a>
                </div>

            </section>

            <section class="donor-toggle-card">

                <input type="checkbox" id="donorToggle">

                <label for="donorToggle">Available to Donate</label>

                <span id="donorToggleStatus">Loading...</span>

            </section>

            <section class="about-card">

                <h2>

                    About

                </h2>

                <div class="about-grid">

                    <div>

                        <strong>Full Name</strong>

                        <p id="aboutName">

                            User Name

                        </p>

                    </div>

                    <div>

                        <strong>Email</strong>

                        <p id="aboutEmail">

                            example@email.com

                        </p>

                    </div>

                    <div>

                        <strong>Phone</strong>

                        <p id="aboutPhone">

                            01XXXXXXXXX

                        </p>

                    </div>

                    <div>

                        <strong>Blood Group</strong>

                        <p id="aboutBlood">

                            O+

                        </p>

                    </div>

                    <div>

                        <strong>Location</strong>

                        <p id="aboutLocation">

                            Dhaka, Bangladesh

                        </p>

                    </div>

                    <div>

                        <strong>Member Since</strong>

                        <p>

                            august 2026

                        </p>

                    </div>

                </div>

            </section>

            <section class="stats-section">

                <div class="stat-card">
                    <h2 id="postCount">0</h2>
                    <p>Posts</p>
                </div>

               

            </section>

            <section class="create-post-card">

                <h2>Create a Quick Post</h2>

                <form id="postForm">

                    <textarea id="postText" placeholder="Share an update, request, or your availability..."></textarea>

                    <div class="upload-area">

                        <label for="postImage">
                            <i class="fa-solid fa-image"></i>
                            Add Photo
                        </label>

                        <input type="file" id="postImage" accept="image/*">

                        <span id="imageName">No image selected</span>

                    </div>

                    <div class="post-buttons">

                        <button type="submit" id="publishPost">
                            <i class="fa-solid fa-paper-plane"></i>
                            Publish
                        </button>

                        <button type="reset" id="clearPost">
                            Clear
                        </button>

                    </div>

                </form>

            </section>

            <section class="timeline">

                <div class="timeline-header">

                    <h2>

                        My Timeline

                    </h2>

                    <button id="refreshTimeline">

                        <i class="fa-solid fa-rotate"></i>

                        Refresh

                    </button>

                </div>

                <div id="timelineContainer">

                    <div class="empty-post">

                        <i class="fa-regular fa-newspaper"></i>

                        <h3>

                            No Posts Yet

                        </h3>

                        <p>

                            Create your first post.
                            It will automatically appear
                            on both your Profile and Home page.

                        </p>

                    </div>

                </div>

            </section>

            <section class="suggested-donors">

                <h2>

                    Suggested Donors

                </h2>

                <div class="donor-grid" id="suggestedDonorGrid"></div>


            </section>

            <section class="activity-section">

                <h2>Recent Activity</h2>

                <div class="activity-list" id="activityList"></div>


                <section class="history-section">

                    <div class="timeline-header">
                        <h2>Donation History</h2>
                        <button id="logDonationBtn">
                            <i class="fa-solid fa-plus"></i>
                            Log Donation
                        </button>
                    </div>

                    <table>

                        <thead>
                            <tr>
                                <th>Date</th>
                                <th>Hospital</th>
                                <th>Blood Group</th>
                                <th>Status</th>
                                <th></th>
                            </tr>
                        </thead>

                        <tbody id="historyBody">
                        </tbody>

                    </table>

                </section>


                <footer>

                    <h3>BloodConnect</h3>

                    <p>

                        Every donation saves lives.
                        Connect. Donate. Inspire.

                    </p>

                    <p>

                        © 2026 BloodConnect.
                        All Rights Reserved.

                    </p>

                </footer>

        </main>

        <div class="modal" id="viewProfileModal">
            <div class="modal-content" style="text-align:center;">
                <span class="closeModal" id="closeViewProfileModal">&times;</span>
                <img id="vpPhoto" src="images/user.png" alt="" style="width:110px;height:110px;border-radius:50%;object-fit:cover;margin-bottom:15px;">
                <h2 id="vpName">Loading...</h2>
                <p id="vpBlood" style="color:#d62828;font-weight:bold;margin-bottom:10px;"></p>
                <div style="text-align:left;margin-top:10px;">
                    <p><strong>Email:</strong> <span id="vpEmail">-</span></p>
                    <p><strong>Phone:</strong> <span id="vpPhone">-</span></p>
                    <p><strong>Location:</strong> <span id="vpLocation">-</span></p>
                </div>
            </div>
        </div>

    </div>

    <script>
        document.addEventListener("DOMContentLoaded", function () {

            const menuBtn = document.getElementById("menuBtn");
            const sidebar = document.querySelector(".sidebar");
            const logoutBtn = document.getElementById("logoutBtn");

            if (menuBtn) {
                menuBtn.addEventListener("click", function () {
                    sidebar.classList.toggle("show");
                });
            }

            document.addEventListener("click", function (e) {
                if (
                    window.innerWidth < 900 &&
                    !sidebar.contains(e.target) &&
                    !menuBtn.contains(e.target)
                ) {
                    sidebar.classList.remove("show");
                }
            });

            if (logoutBtn) {
                logoutBtn.addEventListener("click", function () {
                    if (confirm("Are you sure you want to logout?")) {
                        fetch("api/logout.php", { method: "POST", credentials: "same-origin" }).then(function () {
                            window.location.replace("index.php");
                        });
                    }
                });
            }

            function escapeHtml(str) {
                const div = document.createElement("div");
                div.textContent = str == null ? "" : String(str);
                return div.innerHTML;
            }

            let savedUser = <?php echo json_encode([
                "id" => $me['id'], "name" => $me['name'], "email" => $me['email'],
                "phone" => $me['phone'], "bloodGroup" => $me['blood_group'],
                "location" => trim(($me['division'] ?? '') . ($me['division'] && $me['district'] ? ', ' : '') . ($me['district'] ?? '')),
                "photo" => $me['photo'] ?: 'images/user.png', "coverImage" => $me['cover_image'] ?: "",
                "showEmail" => (bool)($me['show_email'] ?? 1),
                "showPhone" => (bool)($me['show_phone'] ?? 1),
                "showLocation" => (bool)($me['show_location'] ?? 1)
            ]); ?>;

            function loadProfile() {

                document.getElementById("profileName").textContent =
                    savedUser.name || "User Name";

                document.getElementById("aboutName").textContent =
                    savedUser.name || "User Name";

                document.getElementById("profileEmail").textContent =
                    savedUser.email || "example@email.com";

                document.getElementById("bloodGroup").textContent =
                    savedUser.bloodGroup || "O+";

                document.getElementById("aboutBlood").textContent =
                    savedUser.bloodGroup || "O+";

                document.getElementById("aboutEmail").textContent =
                    (savedUser.showEmail ?? true)
                        ? (savedUser.email || "example@email.com")
                        : "Hidden";

                document.getElementById("aboutPhone").textContent =
                    (savedUser.showPhone ?? true)
                        ? (savedUser.phone || "01XXXXXXXXX")
                        : "Hidden";

                document.getElementById("aboutLocation").textContent =
                    (savedUser.showLocation ?? true)
                        ? (savedUser.location || "Dhaka, Bangladesh")
                        : "Hidden";

                if (savedUser.photo && savedUser.photo.trim() !== "") {
                    document.getElementById("profilePhoto").src = savedUser.photo;
                    document.getElementById("headerPhoto").src = savedUser.photo;
                }

                if (savedUser.coverImage && savedUser.coverImage.trim() !== "") {
                    const coverEl = document.getElementById("coverPhoto");
                    if (coverEl) {
                        if (coverEl.tagName === "IMG") {
                            coverEl.src = savedUser.coverImage;
                        } else {
                            coverEl.style.backgroundImage = `url(${savedUser.coverImage})`;
                        }
                    }
                }
            }

            loadProfile();

            const donorToggle = document.getElementById("donorToggle");
            const donorToggleStatus = document.getElementById("donorToggleStatus");

            function loadDonorStatus() {
                fetch("api/donor_status.php", { credentials: "same-origin" })
                    .then(function (res) { return res.json(); })
                    .then(function (data) {
                        if (data.success && donorToggle) {
                            donorToggle.checked = !!data.available;
                            if (donorToggleStatus) {
                                donorToggleStatus.textContent = donorToggle.checked
                                    ? "You are listed on the Donors page."
                                    : "You are not currently listed as available.";
                            }
                        }
                    });
            }

            if (donorToggle) {

                loadDonorStatus();

                donorToggle.addEventListener("change", function () {

                    const formData = new FormData();
                    formData.append("available", donorToggle.checked ? "1" : "0");

                    if (donorToggleStatus) donorToggleStatus.textContent = "Saving...";

                    fetch("api/toggle_donor.php", { method: "POST", body: formData, credentials: "same-origin" })
                        .then(function (res) { return res.json(); })
                        .then(function (data) {
                            if (data.success) {
                                donorToggleStatus.textContent = data.available
                                    ? "You are listed on the Donors page."
                                    : "You are not currently listed as available.";
                            } else {
                                donorToggleStatus.textContent = "Could not save. Try again.";
                                donorToggle.checked = !donorToggle.checked;
                            }
                        })
                        .catch(function () {
                            donorToggleStatus.textContent = "Server error.";
                            donorToggle.checked = !donorToggle.checked;
                        });

                });

            }

            const imageInput = document.getElementById("postImage");
            const imageName = document.getElementById("imageName");
            const postForm = document.getElementById("postForm");
            const postText = document.getElementById("postText");
            const timelineContainer = document.getElementById("timelineContainer");
            const postCount = document.getElementById("postCount");

            if (imageInput) {
                imageInput.addEventListener("change", function () {
                    if (this.files.length > 0) {
                        imageName.textContent = this.files[0].name;
                    } else {
                        imageName.textContent = "No image selected";
                    }
                });
            }

            let posts = [];

            function updatePostCount() {
                if (postCount) postCount.textContent = posts.length;
            }

            function formatDate() {
                return new Date().toLocaleString("en-BD", {
                    dateStyle: "medium",
                    timeStyle: "short"
                });
            }

            function refreshUserPosts() {
                return fetch("api/posts_list.php?mine=1", { credentials: "same-origin" })
                    .then(function (res) { return res.json(); })
                    .then(function (data) {
                        posts = data.success ? data.posts : [];
                        updatePostCount();
                    });
            }

            function renderPosts() {

                refreshUserPosts().then(function () {

                timelineContainer.innerHTML = "";

                if (posts.length === 0) {

                    timelineContainer.innerHTML = `
                <div class="empty-post">
                    <i class="fa-regular fa-newspaper"></i>
                    <h3>No Posts Yet</h3>
                    <p>Create your first post. It will automatically appear on both your Profile and Home page.</p>
                </div>
            `;

                    updatePostCount();
                    return;
                }

                posts.slice().reverse().forEach(function (post) {

                    const card = document.createElement("div");
                    card.className = "post-card";
                    card.dataset.id = post.id;

                    let imageHTML = "";

                    if (post.image && post.image !== "") {
                        imageHTML = `<img src="${escapeHtml(post.image)}" alt="Post Image">`;
                    }

                    const displayText = post.description || "";
                    const displayDate = post.created_at || "";
                    const displayName = post.userName || savedUser.name || "Anonymous";
                    const displayPhoto = post.userPhoto || savedUser.photo || "images/user.png";

                    // ---- Badges: post type / emergency / blood group ----
                    const badges = [];

                    if (post.post_type === "Blood Available") {
                        badges.push(`<span class="badge badge-available">Listed as Available Donor</span>`);
                    } else if (post.post_type === "Blood Request") {
                        badges.push(`<span class="badge badge-request">Blood Request</span>`);
                    } else if (post.post_type) {
                        badges.push(`<span class="badge badge-update">${escapeHtml(post.post_type)}</span>`);
                    }

                    if (post.emergency) {
                        badges.push(`<span class="badge badge-emergency">Emergency</span>`);
                    }

                    if (post.blood_group) {
                        badges.push(`<span class="badge badge-bloodgroup">${escapeHtml(post.blood_group)}</span>`);
                    }

                    const badgesHTML = badges.length
                        ? `<div class="post-badges">${badges.join("")}</div>`
                        : "";

                    // ---- Details: hospital / location / contact / urgency / required date ----
                    const details = [];

                    if (post.hospital) {
                        details.push(`<span class="post-detail-item"><i class="fa-solid fa-hospital"></i>${escapeHtml(post.hospital)}</span>`);
                    }
                    if (post.location) {
                        details.push(`<span class="post-detail-item"><i class="fa-solid fa-location-dot"></i>${escapeHtml(post.location)}</span>`);
                    }
                    if (post.contact) {
                        details.push(`<span class="post-detail-item"><i class="fa-solid fa-phone"></i>${escapeHtml(post.contact)}</span>`);
                    }
                    if (post.urgency) {
                        details.push(`<span class="post-detail-item"><i class="fa-solid fa-triangle-exclamation"></i>${escapeHtml(post.urgency)}</span>`);
                    }
                    if (post.required_date) {
                        details.push(`<span class="post-detail-item"><i class="fa-solid fa-calendar-days"></i>Needed by ${escapeHtml(post.required_date)}</span>`);
                    }

                    const detailsHTML = details.length
                        ? `<div class="post-details">${details.join("")}</div>`
                        : "";

                    // ---- Like / comment state ----
                    const likeCount = parseInt(post.likes, 10) || 0;
                    const commentCount = parseInt(post.comment_count, 10) || 0;
                    const isLiked = !!post.liked_by_me;

                    card.innerHTML = `

                <div class="post-header">
                    <img src="${escapeHtml(displayPhoto)}">
                    <div class="post-user">
                        <h4>${escapeHtml(displayName)}</h4>
                        <span>${escapeHtml(displayDate)}</span>
                    </div>
                </div>

                <div class="post-content">
                    ${badgesHTML}
                    ${detailsHTML}
                    <p>${escapeHtml(displayText)}</p>
                    ${imageHTML}
                </div>

                <div class="post-footer">

                    <button class="likeBtn${isLiked ? " liked" : ""}" data-id="${escapeHtml(post.id)}">
                        <i class="fa-${isLiked ? "solid" : "regular"} fa-heart"></i>
                        <span class="likeLabel">Like</span><span class="likeCountLabel">${likeCount ? " (" + likeCount + ")" : ""}</span>
                    </button>

                    <button class="commentBtn" data-id="${escapeHtml(post.id)}">
                        <i class="fa-regular fa-comment"></i>
                        Comment<span class="commentCountLabel">${commentCount ? " (" + commentCount + ")" : ""}</span>
                    </button>

                    <button class="shareBtn">
                        <i class="fa-solid fa-share"></i>
                        Share
                    </button>

                    <button class="deleteBtn" data-id="${escapeHtml(post.id)}">
                        <i class="fa-solid fa-trash"></i>
                        Delete
                    </button>

                </div>

                <div class="post-comments" id="comments-${escapeHtml(post.id)}">
                    <div class="comment-list">Loading comments...</div>
                    <div class="comment-input-row">
                        <input type="text" class="commentInput" placeholder="Write a comment...">
                        <button class="commentSendBtn" data-id="${escapeHtml(post.id)}">Send</button>
                    </div>
                </div>

            `;

                    timelineContainer.appendChild(card);

                });

                updatePostCount();

                });

            }

            renderPosts();

            if (postForm) {

                postForm.addEventListener("submit", function (e) {

                    e.preventDefault();

                    const text = postText.value.trim();

                    if (text === "") {
                        alert("Write something first.");
                        return;
                    }

                    const file = imageInput.files[0];

                    function submitPost(imageData) {

                        const formData = new FormData();
                        formData.append("postType", "Update");
                        formData.append("bloodGroup", savedUser.bloodGroup || "");
                        formData.append("location", savedUser.location || "");
                        formData.append("contact", savedUser.phone || "");
                        formData.append("description", text);
                        if (imageData) formData.append("image", imageData);

                        fetch("api/posts_create.php", { method: "POST", body: formData, credentials: "same-origin" })
                            .then(function (res) { return res.json(); })
                            .then(function (data) {
                                if (data.success) {
                                    renderPosts();
                                    postForm.reset();
                                    if (imageName) imageName.textContent = "No image selected";
                                } else {
                                    alert(data.message || "Could not publish the post.");
                                }
                            });

                    }

                    if (file) {
                        const reader = new FileReader();
                        reader.onload = function () {
                            submitPost(reader.result);
                        };
                        reader.readAsDataURL(file);
                    } else {
                        submitPost(null);
                    }

                });

            }

            const refreshTimelineBtn = document.getElementById("refreshTimeline");
            if (refreshTimelineBtn) {
                refreshTimelineBtn.addEventListener("click", function () {
                    renderPosts();
                });
            }

            function loadComments(postId, listEl) {
                listEl.innerHTML = "Loading comments...";

                fetch("api/posts_comment.php?postId=" + encodeURIComponent(postId), { credentials: "same-origin" })
                    .then(function (res) { return res.json(); })
                    .then(function (data) {

                        const comments = data.success ? data.comments : [];

                        if (comments.length === 0) {
                            listEl.innerHTML = `<p class="comment-empty">No comments yet. Be the first to comment.</p>`;
                            return;
                        }

                        listEl.innerHTML = comments.map(function (c) {
                            return `
                        <div class="comment-item">
                            <img src="${escapeHtml(c.userPhoto || "images/user.png")}">
                            <div class="comment-item-body">
                                <h5>${escapeHtml(c.userName || "Anonymous")}</h5>
                                <p>${escapeHtml(c.comment)}</p>
                            </div>
                        </div>
                    `;
                        }).join("");
                    });
            }

            function updateCommentCount(card, count) {
                const label = card.querySelector(".commentCountLabel");
                if (label) label.textContent = count ? " (" + count + ")" : "";
            }

            timelineContainer.addEventListener("click", function (e) {

                if (e.target.closest(".likeBtn")) {

                    const btn = e.target.closest(".likeBtn");
                    const postId = btn.dataset.id;

                    const formData = new FormData();
                    formData.append("postId", postId);

                    fetch("api/posts_like.php", { method: "POST", body: formData, credentials: "same-origin" })
                        .then(function (res) { return res.json(); })
                        .then(function (data) {

                            if (!data.success) return;

                            const icon = btn.querySelector("i");
                            const countLabel = btn.querySelector(".likeCountLabel");

                            if (data.liked) {
                                btn.classList.add("liked");
                                icon.className = "fa-solid fa-heart";
                            } else {
                                btn.classList.remove("liked");
                                icon.className = "fa-regular fa-heart";
                            }

                            if (countLabel) {
                                countLabel.textContent = data.likes ? " (" + data.likes + ")" : "";
                            }

                        });

                }

                if (e.target.closest(".commentBtn")) {

                    const btn = e.target.closest(".commentBtn");
                    const postId = btn.dataset.id;
                    const panel = document.getElementById("comments-" + postId);

                    if (!panel) return;

                    const nowOpen = panel.classList.toggle("open");

                    if (nowOpen && !panel.dataset.loaded) {
                        panel.dataset.loaded = "1";
                        loadComments(postId, panel.querySelector(".comment-list"));
                    }

                }

                if (e.target.closest(".commentSendBtn")) {

                    const btn = e.target.closest(".commentSendBtn");
                    const postId = btn.dataset.id;
                    const panel = document.getElementById("comments-" + postId);
                    const input = panel.querySelector(".commentInput");
                    const comment = input.value.trim();

                    if (comment === "") return;

                    const formData = new FormData();
                    formData.append("postId", postId);
                    formData.append("comment", comment);

                    fetch("api/posts_comment.php", { method: "POST", body: formData, credentials: "same-origin" })
                        .then(function (res) { return res.json(); })
                        .then(function (data) {

                            if (!data.success) {
                                alert(data.message || "Could not add comment.");
                                return;
                            }

                            input.value = "";
                            loadComments(postId, panel.querySelector(".comment-list"));

                            const card = panel.closest(".post-card");
                            const post = posts.find(function (p) { return String(p.id) === String(postId); });
                            if (post) {
                                post.comment_count = (parseInt(post.comment_count, 10) || 0) + 1;
                                updateCommentCount(card, post.comment_count);
                            }

                        });

                }

                if (e.target.closest(".shareBtn")) {

                    const card = e.target.closest(".post-card");
                    const text = card.querySelector(".post-content p").textContent;

                    if (navigator.share) {
                        navigator.share({ title: "BloodConnect", text: text });
                    } else {
                        navigator.clipboard.writeText(text);
                        alert("Post copied to clipboard.");
                    }

                }

                if (e.target.closest(".deleteBtn")) {

                    const btn = e.target.closest(".deleteBtn");
                    const postId = btn.dataset.id;

                    if (confirm("Delete this post?")) {

                        const formData = new FormData();
                        formData.append("postId", postId);

                        fetch("api/posts_delete.php", { method: "POST", body: formData, credentials: "same-origin" })
                            .then(function (res) { return res.json(); })
                            .then(function () { renderPosts(); });

                    }

                }

            });

            const donationCountEl = document.getElementById("donationCount");
            const livesSavedCountEl = document.getElementById("livesSavedCount");
            const friendCountEl = document.getElementById("friendCount");
            const historyBody = document.getElementById("historyBody");
            const logDonationBtn = document.getElementById("logDonationBtn");

            let donations = [];

            function refreshDonations() {
                return fetch("api/donations_list.php", { credentials: "same-origin" })
                    .then(function (res) { return res.json(); })
                    .then(function (data) { donations = data.success ? data.donations : []; });
            }

            function renderDonations() {

                refreshDonations().then(function () {

                if (donationCountEl) donationCountEl.textContent = donations.length;
                if (livesSavedCountEl) livesSavedCountEl.textContent = donations.length * 3;

                if (historyBody) {

                    historyBody.innerHTML = "";

                    if (donations.length === 0) {

                        historyBody.innerHTML = `
                    <tr>
                        <td colspan="5" style="text-align:center; color:#888;">
                            No donations logged yet.
                        </td>
                    </tr>
                `;

                    } else {

                        donations.slice().reverse().forEach(function (d) {

                            const row = document.createElement("tr");

                            row.innerHTML = `
                        <td>${escapeHtml(d.donation_date)}</td>
                        <td>${escapeHtml(d.hospital)}</td>
                        <td>${escapeHtml(d.blood_group)}</td>
                        <td>${escapeHtml(d.status)}</td>
                        <td>
                            ${Number(d.can_delete) ? `<button class="deleteDonationBtn" data-id="${escapeHtml(d.id)}">
                                <i class="fa-solid fa-trash"></i>
                            </button>` : "Verified"}
                        </td>
                    `;

                            historyBody.appendChild(row);

                        });

                    }

                }

                // Friends/network feature not implemented yet.
                if (friendCountEl) friendCountEl.textContent = 0;

                });

            }

            if (logDonationBtn) {

                logDonationBtn.addEventListener("click", function () {

                    const hospital = prompt("Hospital name:");

                    if (!hospital || hospital.trim() === "") return;

                    const formData = new FormData();
                    formData.append("hospital", hospital.trim());

                    fetch("api/donations_create.php", { method: "POST", body: formData, credentials: "same-origin" })
                        .then(function (res) { return res.json(); })
                        .then(function (data) {
                            if (data.success) {
                                renderDonations();
                                renderActivity();
                            } else {
                                alert(data.message || "Could not log the donation.");
                            }
                        });

                });

            }

            if (historyBody) {

                historyBody.addEventListener("click", function (e) {

                    if (e.target.closest(".deleteDonationBtn")) {

                        const btn = e.target.closest(".deleteDonationBtn");
                        const donationId = btn.dataset.id;

                        if (confirm("Delete this donation record?")) {

                            const formData = new FormData();
                            formData.append("id", donationId);

                            fetch("api/donations_delete.php", { method: "POST", body: formData, credentials: "same-origin" })
                                .then(function (res) { return res.json(); })
                                .then(function () {
                                    renderDonations();
                                    renderActivity();
                                });

                        }

                    }

                });

            }

            function renderSuggestedDonors() {

                const grid = document.getElementById("suggestedDonorGrid");
                if (!grid) return;

                fetch("api/users_suggest.php", { credentials: "same-origin" })
                    .then(function (res) { return res.json(); })
                    .then(function (data) {

                        const suggestions = data.success ? data.donors : [];

                        grid.innerHTML = "";

                        if (suggestions.length === 0) {
                            grid.innerHTML = `<p style="color:#888;">No other donors registered yet.</p>`;
                            return;
                        }

                        suggestions.forEach(function (donor) {

                            const card = document.createElement("div");
                            card.className = "donor-card";

                            card.innerHTML = `
                        <img src="${escapeHtml(donor.photo || "images/user.png")}" alt="">
                        <h3>${escapeHtml(donor.name || "Unknown")}</h3>
                        <p>${escapeHtml(donor.blood_group || "N/A")}</p>
                        <button class="viewDonorBtn" data-id="${escapeHtml(donor.id)}">View Profile</button>
                    `;

                            grid.appendChild(card);

                        });

                    });

            }

            // ---- View Profile modal (Suggested Donors) ----

            const viewProfileModal = document.getElementById("viewProfileModal");
            const closeViewProfileModal = document.getElementById("closeViewProfileModal");
            const suggestedDonorGrid = document.getElementById("suggestedDonorGrid");

            if (closeViewProfileModal) {
                closeViewProfileModal.addEventListener("click", function () {
                    viewProfileModal.style.display = "none";
                });
            }

            if (viewProfileModal) {
                viewProfileModal.addEventListener("click", function (e) {
                    if (e.target === viewProfileModal) viewProfileModal.style.display = "none";
                });
            }

            if (suggestedDonorGrid) {

                // Event delegation: donor-grid dynamically re-renders,
                // so a single listener on the parent avoids stacking
                // duplicate handlers on every renderSuggestedDonors() call.
                suggestedDonorGrid.addEventListener("click", function (e) {

                    const btn = e.target.closest(".viewDonorBtn");
                    if (!btn) return;

                    const userId = btn.dataset.id;
                    if (!userId) return;

                    fetch("api/user_profile.php?id=" + encodeURIComponent(userId), { credentials: "same-origin" })
                        .then(function (res) { return res.json(); })
                        .then(function (data) {

                            if (!data.success) {
                                alert(data.message || "Could not load profile.");
                                return;
                            }

                            const u = data.user;

                            document.getElementById("vpPhoto").src = u.photo || "images/user.png";
                            document.getElementById("vpName").textContent = u.name || "Unknown";
                            document.getElementById("vpBlood").textContent = u.bloodGroup || "N/A";
                            document.getElementById("vpEmail").textContent = u.email || "Hidden";
                            document.getElementById("vpPhone").textContent = u.phone || "Hidden";
                            document.getElementById("vpLocation").textContent = u.location || "Hidden";

                            viewProfileModal.style.display = "flex";

                        })
                        .catch(function () {
                            alert("Server error while loading profile.");
                        });

                });

            }

            function renderActivity() {

                const listEl = document.getElementById("activityList");
                if (!listEl) return;

                Promise.all([
                    fetch("api/posts_list.php?mine=1", { credentials: "same-origin" }).then(r => r.json()),
                    fetch("api/donations_list.php", { credentials: "same-origin" }).then(r => r.json())
                ]).then(function ([postsData, donationsData]) {

                const myPosts = postsData.success ? postsData.posts : [];
                const myDonations = donationsData.success ? donationsData.donations : [];

                const events = [];

                myPosts.forEach(function (p) {
                    events.push({
                        icon: "fa-square-plus",
                        title: p.post_type ? "Post: " + p.post_type : "New Post",
                        desc: (p.description || "").slice(0, 80),
                        time: p.id || Date.now(),
                        label: p.created_at || ""
                    });
                });

                myDonations.forEach(function (d) {
                    events.push({
                        icon: "fa-droplet",
                        title: "Blood Donation Completed",
                        desc: "You donated blood at " + d.hospital,
                        time: d.id,
                        label: d.donation_date
                    });
                });

                events.sort((a, b) => b.time - a.time);

                const recent = events.slice(0, 6);

                listEl.innerHTML = "";

                if (recent.length === 0) {
                    listEl.innerHTML = `<p style="color:#888; padding:20px;">No activity yet.</p>`;
                    return;
                }

                recent.forEach(function (ev) {

                    const item = document.createElement("div");
                    item.className = "activity-item";

                    item.innerHTML = `
                <i class="fa-solid ${escapeHtml(ev.icon)}"></i>
                <div>
                    <h4>${escapeHtml(ev.title)}</h4>
                    <p>${escapeHtml(ev.desc || "")}</p>
                </div>
                <span>${escapeHtml(ev.label)}</span>
            `;

                    listEl.appendChild(item);

                });

                });

            }

            function refreshEverything() {
                loadProfile();
                loadDonorStatus();
                renderPosts();
                renderDonations();
                renderSuggestedDonors();
                renderActivity();
            }

            window.addEventListener("focus", refreshEverything);

            document.addEventListener("visibilitychange", function () {
                if (!document.hidden) {
                    refreshEverything();
                }
            });

            updatePostCount();
            renderPosts();
            renderDonations();
            renderSuggestedDonors();
            renderActivity();

        });
    </script>

</body>

</html>