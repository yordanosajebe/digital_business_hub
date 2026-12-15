"use strict";

/* =====================================================
   FINAL PROFESSIONAL SCRIPT.JS
   Digital Business Hub
===================================================== */

document.addEventListener("DOMContentLoaded", function () {

    loadHeader();

    loadFooter();

    setupInputEffects();

    setupForms();

});


/* =====================================================
   1. LOAD GLOBAL HEADER
===================================================== */
function loadHeader() {

    const header = document.getElementById("header");

    if (header) {

        fetch("/digital_business_hub/frontend/header.html")
            .then(response => response.text())
            .then(data => {

                header.innerHTML = data;

                highlightActivePage();

                hideAuthLinksOnAuthPages();

            })
            .catch(error => {
                console.error("Header failed to load:", error);
            });

    }

}

/* =====================================================
   1c. HIDE LOGIN/SIGNUP BUTTONS ON AUTH PAGES
===================================================== */
function hideAuthLinksOnAuthPages() {
    const page = window.location.pathname;
    const authPages = ['/register.html', '/login.html', '/forgot-password.html', '/reset-password.html'];
    const isAuthPage = authPages.some(p => page.endsWith(p));

    if (isAuthPage) {
        const topRight = document.querySelector('.top-right');
        if (topRight) topRight.style.display = 'none';
    }
}

/* =====================================================
   1b. LOAD GLOBAL FOOTER
===================================================== */
function loadFooter() {

    const footer = document.getElementById("footer");

    if (footer) {

        fetch("/digital_business_hub/frontend/footer.html")
            .then(response => response.text())
            .then(data => {
                footer.innerHTML = data;
            })
            .catch(error => {
                console.error("Footer failed to load:", error);
            });

    }

}


/* =====================================================
   2. ACTIVE PAGE INDICATOR
===================================================== */
function highlightActivePage() {

    let currentPage = window.location.pathname;

    let links = document.querySelectorAll(".menu a");

    links.forEach(link => {

        let linkPage = new URL(link.href).pathname;

        if (linkPage === currentPage) {
            link.classList.add("active");
        }

    });

}


/* =====================================================
   3. LOGOUT FUNCTION
===================================================== */
function logoutUser() {

    let confirmLogout = confirm("Are you sure you want to logout?");

    if (confirmLogout) {
        window.location.href = "/digital_business_hub/frontend/login.html";
    }

}


/* =====================================================
   4. SHOW / HIDE PASSWORD
===================================================== */
function togglePassword(id) {

    const input = document.getElementById(id);

    if (!input) return;

    if (input.type === "password") {
        input.type = "text";
    } else {
        input.type = "password";
    }

}


/* =====================================================
   5. FORM HANDLING
===================================================== */
function setupForms() {

    document.addEventListener("submit", function (e) {

        /* LOGIN FORM */
        if (e.target.id === "loginForm") {

            e.preventDefault();

            alert("Login successful (frontend demo)");

            window.location.href = "/digital_business_hub/frontend/dashboard.html";
        }

        /* REGISTER FORM */
        if (e.target.id === "registerForm") {

            e.preventDefault();

            alert("Registration successful (frontend demo)");

            window.location.href = "/digital_business_hub/frontend/login.html";
        }

    });

}


/* =====================================================
   6. INPUT EFFECTS
===================================================== */
function setupInputEffects() {

    const inputs = document.querySelectorAll("input, textarea");

    inputs.forEach(input => {

        input.addEventListener("focus", function () {
            this.classList.add("input-active");
        });

        input.addEventListener("blur", function () {
            this.classList.remove("input-active");
        });

    });

}


/* =====================================================
   7. SCROLL TO TOP BUTTON (OPTIONAL READY)
===================================================== */
function scrollTopPage() {

    window.scrollTo({
        top: 0,
        behavior: "smooth"
    });

}



/* ================= OPPORTUNITIES SEARCH ================= */

document.addEventListener("DOMContentLoaded", () => {

    const searchInput = document.getElementById("searchInput");

    if(searchInput){

        searchInput.addEventListener("keyup", () => {

            const filter = searchInput.value.toLowerCase();
            const cards = document.querySelectorAll(".job-card");

            cards.forEach(card => {

                const text = card.innerText.toLowerCase();

                if(text.includes(filter)){
                    card.style.display = "block";
                }else{
                    card.style.display = "none";
                }

            });

        });

    }

});

document.addEventListener("DOMContentLoaded", () => {

    let progress = 0; // this will later come from backend

    document.getElementById("progress").innerText = progress + "%";

});