<?php
require_once "auth.php";
require_once "db.php";
requireLogin();
requireRole("student");
$name = $_SESSION["name"] ?? "Student";
$initial = strtoupper(substr($name, 0, 1));
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width,initial-scale=1.0">
<title>Resources | Student Portal</title>
<style>
*,*::before,*::after{box-sizing:border-box;margin:0;padding:0}
body{font-family:'Segoe UI',system-ui,sans-serif;background:#f1f5f9;display:flex;min-height:100vh}
.sidebar{width:260px;min-width:260px;background:#0f172a;display:flex;flex-direction:column;padding:28px 20px;position:sticky;top:0;height:100vh;overflow-y:auto}
.sidebar-brand h2{font-size:18px;font-weight:800;color:#fff;margin-bottom:3px}
.sidebar-brand p{font-size:11px;color:#94a3b8;margin-bottom:28px}
.sidebar-menu{display:flex;flex-direction:column;gap:4px}
.sidebar-menu a{display:block;padding:11px 14px;color:#cbd5e1;text-decoration:none;border-radius:8px;font-size:14px;transition:background .18s,color .18s}
.sidebar-menu a:hover,.sidebar-menu a.active{background:#2563eb;color:#fff}
.main{flex:1;padding:28px 32px;overflow-y:auto}
.topbar{display:flex;align-items:center;justify-content:space-between;background:#fff;border-radius:12px;padding:18px 24px;box-shadow:0 2px 12px rgba(0,0,0,.07);margin-bottom:28px}
.topbar h1{font-size:22px;font-weight:800;color:#1e293b;margin-bottom:3px}
.topbar p{font-size:13px;color:#64748b}
.av{width:44px;height:44px;border-radius:50%;background:#2563eb;color:#fff;font-weight:700;font-size:16px;display:flex;align-items:center;justify-content:center}
.search-bar{display:flex;gap:12px;margin-bottom:20px}
.search-bar input{flex:1;padding:11px 16px;border:1.5px solid #e2e8f0;border-radius:10px;font-size:14px;outline:none;font-family:inherit;transition:border-color .15s}
.search-bar input:focus{border-color:#2563eb}
.filter-tabs{display:flex;gap:8px;flex-wrap:wrap;margin-bottom:20px}
.ftab{padding:7px 18px;border-radius:99px;border:1.5px solid #e2e8f0;background:#fff;color:#64748b;font-size:13px;font-weight:600;cursor:pointer;transition:all .15s}
.ftab:hover{border-color:#2563eb;color:#2563eb}
.ftab.on{background:#2563eb;border-color:#2563eb;color:#fff}
.count{font-size:13px;color:#64748b;margin-bottom:16px}
.count strong{color:#0f172a}
.res-grid{display:grid;grid-template-columns:repeat(auto-fill,minmax(300px,1fr));gap:20px}
.res-card{background:#fff;border-radius:14px;padding:24px;box-shadow:0 1px 8px rgba(0,0,0,.07);border:1.5px solid #f1f5f9;transition:all .2s;display:flex;flex-direction:column;gap:12px}
.res-card:hover{border-color:#bfdbfe;transform:translateY(-3px);box-shadow:0 10px 28px rgba(37,99,235,.1)}
.res-tag{display:inline-flex;align-items:center;gap:5px;padding:4px 12px;border-radius:99px;font-size:11px;font-weight:700;width:fit-content}
.tag-web{background:#eff6ff;color:#2563eb}
.tag-prog{background:#f0fdf4;color:#16a34a}
.tag-db{background:#fffbeb;color:#d97706}
.tag-career{background:#f5f3ff;color:#7c3aed}
.tag-design{background:#fef2f2;color:#dc2626}
.tag-biz{background:#f0fdfa;color:#0891b2}
.res-card h3{font-size:15px;font-weight:700;color:#0f172a}
.res-card p{font-size:13px;color:#64748b;line-height:1.75;flex:1}
.res-foot{display:flex;align-items:center;justify-content:space-between;padding-top:12px;border-top:1px solid #f1f5f9;margin-top:auto}
.res-meta{font-size:11px;color:#94a3b8}
.open-btn{display:inline-flex;align-items:center;gap:5px;padding:8px 16px;background:#2563eb;color:#fff;border-radius:8px;font-size:12px;font-weight:700;text-decoration:none;transition:all .15s}
.open-btn:hover{background:#1d4ed8;transform:translateY(-1px)}
</style>
</head>
<body>
<aside class="sidebar">
    <div class="sidebar-brand"><h2>Digital Hub</h2><p>Student Portal</p></div>
    <nav class="sidebar-menu">
        <a href="student-dashboard.php">🏠 Dashboard</a>
        <a href="profile.php">👤 My Profile</a>
        <a href="resume.php">📄 CV / Resume</a>
        <a href="job.php">💼 Opportunities</a>
        <a href="applications.php">📬 Applications</a>
        <a href="student-resources.php" class="active">🎓 Resources</a>
        <a href="logout.php">🚪 Logout</a>
    </nav>
</aside>
<main class="main">
    <div class="topbar">
        <div><h1>🎓 Learning Resources</h1><p>Free guides, tutorials, and career resources to grow your skills.</p></div>
        <div class="av"><?php echo $initial; ?></div>
    </div>
    <div class="search-bar">
        <input type="text" id="resSearch" placeholder="Search resources...">
    </div>
    <div class="filter-tabs">
        <button class="ftab on" onclick="filterCat('all',this)">All</button>
        <button class="ftab" onclick="filterCat('web',this)">🌐 Web Dev</button>
        <button class="ftab" onclick="filterCat('prog',this)">💻 Programming</button>
        <button class="ftab" onclick="filterCat('db',this)">🗄 Database</button>
        <button class="ftab" onclick="filterCat('career',this)">💼 Career</button>
        <button class="ftab" onclick="filterCat('design',this)">🎨 Design</button>
        <button class="ftab" onclick="filterCat('biz',this)">📊 Business</button>
    </div>
    <div class="count">Showing <strong id="resCount">12</strong> resources</div>
    <div class="res-grid" id="resGrid">
        <div class="res-card" data-cat="web"><span class="res-tag tag-web">🌐 Web Dev</span><h3>HTML & CSS Fundamentals</h3><p>Master the foundation of modern web design. Learn semantic HTML, CSS layouts, flexbox, and grid systems.</p><div class="res-foot"><span class="res-meta">📄 Free · W3Schools</span><a href="https://www.w3schools.com/html/" target="_blank" class="open-btn">📖 Open →</a></div></div>
        <div class="res-card" data-cat="web"><span class="res-tag tag-web">🌐 Web Dev</span><h3>CSS Flexbox & Grid</h3><p>Build responsive layouts with CSS Flexbox and Grid. Interactive examples and visual explanations.</p><div class="res-foot"><span class="res-meta">📄 Free · CSS-Tricks</span><a href="https://css-tricks.com/snippets/css/a-guide-to-flexbox/" target="_blank" class="open-btn">📖 Open →</a></div></div>
        <div class="res-card" data-cat="prog"><span class="res-tag tag-prog">💻 Programming</span><h3>JavaScript Full Course</h3><p>From variables to async/await — a complete JavaScript guide for beginners and intermediate developers.</p><div class="res-foot"><span class="res-meta">🎥 Free · freeCodeCamp</span><a href="https://www.freecodecamp.org/learn/javascript-algorithms-and-data-structures/" target="_blank" class="open-btn">📖 Open →</a></div></div>
        <div class="res-card" data-cat="prog"><span class="res-tag tag-prog">💻 Programming</span><h3>PHP for Beginners</h3><p>Learn server-side programming with PHP. Variables, functions, forms, sessions, and database integration.</p><div class="res-foot"><span class="res-meta">📄 Free · PHP.net</span><a href="https://www.php.net/manual/en/getting-started.php" target="_blank" class="open-btn">📖 Open →</a></div></div>
        <div class="res-card" data-cat="prog"><span class="res-tag tag-prog">💻 Programming</span><h3>Python for Beginners</h3><p>Learn Python from scratch. Variables, loops, functions, and object-oriented programming.</p><div class="res-foot"><span class="res-meta">📄 Free · Python.org</span><a href="https://docs.python.org/3/tutorial/" target="_blank" class="open-btn">📖 Open →</a></div></div>
        <div class="res-card" data-cat="db"><span class="res-tag tag-db">🗄 Database</span><h3>MySQL Complete Tutorial</h3><p>Learn database design, SQL queries, joins, indexes, and relational database structures from scratch.</p><div class="res-foot"><span class="res-meta">📄 Free · W3Schools</span><a href="https://www.w3schools.com/mysql/" target="_blank" class="open-btn">📖 Open →</a></div></div>
        <div class="res-card" data-cat="career"><span class="res-tag tag-career">💼 Career</span><h3>Professional CV Writing</h3><p>Step-by-step guide to writing a CV that gets noticed. Templates, tips, and real examples for students.</p><div class="res-foot"><span class="res-meta">📄 Free · Canva</span><a href="https://www.canva.com/learn/how-to-write-a-resume/" target="_blank" class="open-btn">📖 Open →</a></div></div>
        <div class="res-card" data-cat="career"><span class="res-tag tag-career">💼 Career</span><h3>Interview Preparation</h3><p>Common interview questions, how to answer them, body language tips, and follow-up strategies.</p><div class="res-foot"><span class="res-meta">📄 Free · Indeed</span><a href="https://www.indeed.com/career-advice/interviewing/how-to-prepare-for-an-interview" target="_blank" class="open-btn">📖 Open →</a></div></div>
        <div class="res-card" data-cat="career"><span class="res-tag tag-career">💼 Career</span><h3>LinkedIn Profile Tips</h3><p>Build a LinkedIn profile that attracts recruiters. Profile photo, headline, summary, and skills tips.</p><div class="res-foot"><span class="res-meta">📄 Free · LinkedIn</span><a href="https://www.linkedin.com/help/linkedin/answer/a554351" target="_blank" class="open-btn">📖 Open →</a></div></div>
        <div class="res-card" data-cat="design"><span class="res-tag tag-design">🎨 Design</span><h3>UI/UX Design Fundamentals</h3><p>Learn how to design user-friendly, accessible, and modern interfaces. Color theory and wireframing.</p><div class="res-foot"><span class="res-meta">🎥 Free · Google</span><a href="https://www.coursera.org/professional-certificates/google-ux-design" target="_blank" class="open-btn">📖 Open →</a></div></div>
        <div class="res-card" data-cat="biz"><span class="res-tag tag-biz">📊 Business</span><h3>Digital Marketing</h3><p>SEO, social media marketing, email campaigns, and analytics — everything you need to market online.</p><div class="res-foot"><span class="res-meta">🎥 Free · Google</span><a href="https://learndigital.withgoogle.com/digitalgarage/course/digital-marketing" target="_blank" class="open-btn">📖 Open →</a></div></div>
        <div class="res-card" data-cat="biz"><span class="res-tag tag-biz">📊 Business</span><h3>Entrepreneurship Basics</h3><p>Understand startup creation, business models, lean methodology, and how to launch your own venture.</p><div class="res-foot"><span class="res-meta">🎥 Free · Coursera</span><a href="https://www.coursera.org/learn/wharton-entrepreneurship" target="_blank" class="open-btn">📖 Open →</a></div></div>
    </div>
    <div id="noResults" style="display:none;text-align:center;padding:60px;color:#94a3b8"><div style="font-size:48px;margin-bottom:12px">🔍</div><p>No resources found.</p></div>
</main>
<script>
let activeCat='all';
function filterCat(cat,btn){activeCat=cat;document.querySelectorAll('.ftab').forEach(b=>b.classList.remove('on'));btn.classList.add('on');applyFilters();}
function applyFilters(){const q=document.getElementById('resSearch').value.toLowerCase().trim();const cards=document.querySelectorAll('.res-card');let v=0;cards.forEach(c=>{const show=(activeCat==='all'||c.dataset.cat===activeCat)&&(!q||c.innerText.toLowerCase().includes(q));c.style.display=show?'':'none';if(show)v++;});document.getElementById('resCount').textContent=v;document.getElementById('noResults').style.display=v===0?'':'';}
document.getElementById('resSearch').addEventListener('keyup',applyFilters);
</script>
</body>
</html>
