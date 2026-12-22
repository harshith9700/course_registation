/* LearnSphere front end.
 * Talks to the PHP backend (same origin) for courses, sign-in, enrolments.
 * Open the site through your web server, e.g.
 *   http://localhost/online_course_registration/frontend/index.html
 * If your backend lives elsewhere, set window.LEARNSPHERE_API before this script loads.
 */
const API = window.LEARNSPHERE_API || "../backend/";

const $ = s => document.querySelector(s);
const money = n => "₹" + Number(n).toLocaleString("en-IN");

// Everything that comes from the server or the user is escaped before it goes into innerHTML.
const esc = s => String(s ?? "").replace(/[&<>"']/g, ch => (
    { "&": "&amp;", "<": "&lt;", ">": "&gt;", '"': "&quot;", "'": "&#39;" }[ch]
));

const THEMES = {
    Development: { icon: "</>", color: "linear-gradient(135deg,#236b60,#102f43)" },
    Data:        { icon: "▥",   color: "linear-gradient(135deg,#a56a35,#563d31)" },
    Design:      { icon: "✳",   color: "linear-gradient(135deg,#8b6bba,#413d72)" },
    Business:    { icon: "↗",   color: "linear-gradient(135deg,#b65b6b,#713b56)" }
};
const DEFAULT_THEME = { icon: "◈", color: "linear-gradient(135deg,#398c83,#20505c)" };
const theme = c => THEMES[c.category] || DEFAULT_THEME;

let courses = [];          // loaded from backend/student/courses.php
let currentUser = null;    // loaded from backend/auth/me.php
let enrolments = [];       // loaded from backend/student/dashboard.php
let toastTimer;

/* ---------- helpers ---------- */

async function api(path, options = {}) {
    const response = await fetch(API + path, { credentials: "same-origin", ...options });
    let data = null;
    try {
        data = await response.json();
    } catch (err) {
        data = { success: false, message: "Unexpected response from the server." };
    }
    return { ok: response.ok, status: response.status, data };
}

function post(path, fields) {
    return api(path, { method: "POST", body: new URLSearchParams(fields) });
}

function notify(msg) {
    const t = $("#toast");
    t.textContent = msg;
    t.classList.add("show");
    clearTimeout(toastTimer);
    toastTimer = setTimeout(() => t.classList.remove("show"), 3200);
}

function updateHeader() {
    const u = currentUser;
    $("#welcome").textContent = u ? `Hi, ${u.name.split(" ")[0]}` : "";
    $("#accountBtn").textContent = !u ? "Sign in" : (u.role === "admin" ? "Admin panel" : "My learning");
}

function openModal(html) {
    $("#modalContent").innerHTML = html;
    $("#modalBackdrop").classList.remove("hidden");
}

function closeModal() {
    $("#modalBackdrop").classList.add("hidden");
}

function enrolmentFor(courseId) {
    return enrolments.find(e => e.course_id === courseId) || null;
}

async function loadSession() {
    try {
        const { data } = await api("auth/me.php");
        currentUser = data.user || null;
    } catch (err) {
        currentUser = null;
    }
    await loadEnrolments();
    updateHeader();
}

async function loadEnrolments() {
    enrolments = [];
    if (!currentUser || currentUser.role !== "student") return;
    try {
        const { ok, data } = await api("student/dashboard.php");
        if (ok && data.success) enrolments = data.courses;
    } catch (err) {
        console.error(err);
    }
}

async function loadCourses() {
    try {
        const { ok, data } = await api("student/courses.php");
        if (!ok || !data.success) throw new Error(data.message || "Could not load courses");
        courses = data.courses;
        renderCourses();
    } catch (err) {
        console.error(err);
        $("#courseGrid").innerHTML =
            '<div class="error-box">Could not load courses. Make sure the site is opened through your web server ' +
            "(for example http://localhost/online_course_registration/frontend/index.html) and the database is imported.</div>";
    }
}

/* ---------- course catalogue ---------- */

function renderCourses() {
    const q = $("#searchInput").value.toLowerCase();
    const cat = $("#categoryFilter").value;

    const found = courses.filter(c =>
        (cat === "all" || c.category === cat) &&
        `${c.title} ${c.description} ${c.category}`.toLowerCase().includes(q)
    );

    $("#courseGrid").innerHTML = found.length
        ? found.map(c => `
            <article class="course-card">
                <div class="course-cover" style="background:${theme(c).color}">
                    <span class="cover-icon">${esc(theme(c).icon)}</span>
                    <small>${esc(c.duration)}</small>
                </div>
                <div class="course-info">
                    <span class="category">${esc(c.category)} · ${esc(c.level)}</span>
                    <h3>${esc(c.title)}</h3>
                    <p>${esc(c.description)}</p>
                    <div class="course-meta">
                        <div>
                            <strong>${money(c.fee)}</strong><br>
                            <span>One-time fee</span>
                        </div>
                        <button data-course="${c.id}">View course →</button>
                    </div>
                </div>
            </article>
        `).join("")
        : '<div class="empty">No courses found. Try another search.</div>';
}

/* ---------- sign in / sign up ---------- */

function authForm(mode = "signup") {
    const signup = mode === "signup";

    openModal(`
        <span class="eyebrow">${signup ? "START YOUR JOURNEY" : "WELCOME BACK"}</span>
        <h2 id="modalTitle">${signup ? "Create your account" : "Sign in to LearnSphere"}</h2>
        <p class="sub">${signup ? "Join our learning community and keep track of your courses." : "Access your courses and continue learning."}</p>

        <form id="authForm">
            ${signup ? `
                <div class="field">
                    <label for="f-name">Full name</label>
                    <input id="f-name" name="name" required minlength="2" maxlength="100" placeholder="Your name" autocomplete="name">
                </div>
            ` : ""}

            <div class="field">
                <label for="f-email">Email address</label>
                <input id="f-email" name="email" type="email" required maxlength="150" placeholder="you@example.com" autocomplete="email">
            </div>

            <div class="field">
                <label for="f-pass">Password</label>
                <input id="f-pass" name="password" type="password" required minlength="8" placeholder="At least 8 characters" autocomplete="${signup ? "new-password" : "current-password"}">
            </div>

            <button class="btn btn-primary" type="submit">${signup ? "Create account" : "Sign in"} →</button>
        </form>

        <p class="switch">
            ${signup ? 'Already have an account? <a id="switchAuth" href="#">Sign in</a>' : 'New to LearnSphere? <a id="switchAuth" href="#">Create an account</a>'}
        </p>
    `);

    $("#authForm").addEventListener("submit", async e => {
        e.preventDefault();
        const form = e.target;
        const submit = form.querySelector("button[type=submit]");
        submit.disabled = true;

        try {
            const { data } = await api(signup ? "auth/register.php" : "auth/login.php", {
                method: "POST",
                body: new FormData(form)
            });

            if (!data.success) {
                notify(data.message || "Something went wrong.");
                return;
            }

            if (signup) {
                notify("Account created successfully! Please sign in.");
                authForm("login");
                return;
            }

            currentUser = data.user;
            await loadEnrolments();
            closeModal();
            updateHeader();
            notify(currentUser.role === "admin" ? "Welcome, admin! Open the Admin panel from the top right." : "Welcome back!");
        } catch (error) {
            console.error(error);
            notify("Unable to connect to the server.");
        } finally {
            submit.disabled = false;
        }
    });

    $("#switchAuth").addEventListener("click", e => {
        e.preventDefault();
        authForm(signup ? "login" : "signup");
    });
}

async function signOut() {
    try {
        await post("auth/logout.php", {});
    } catch (err) {
        console.error(err);
    }
    currentUser = null;
    enrolments = [];
    closeModal();
    updateHeader();
    notify("You have been signed out.");
}

/* ---------- course details, enrolment ---------- */

function courseDetails(id) {
    const c = courses.find(x => x.id === id);
    if (!c) return;

    const en = enrolmentFor(id);
    let label = "Enrol now →", disabled = "";
    if (en) {
        if (en.status === "Approved") label = "Open course materials →";
        else if (en.status === "Pending") { label = "Enrolment pending approval"; disabled = "disabled"; }
        else { label = "Enrolment was rejected"; disabled = "disabled"; }
    }

    openModal(`
        <span class="eyebrow">${esc(c.category.toUpperCase())} · ${esc(c.level.toUpperCase())}</span>
        <h2 id="modalTitle">${esc(c.title)}</h2>
        <p class="sub">${esc(c.description)} This course includes guided lessons and practical learning resources.</p>

        <div class="course-summary">
            <span>${esc(c.duration)}<br><small>Course duration</small></span>
            <strong>${money(c.fee)}</strong>
        </div>

        <h3 style="font-size:15px;letter-spacing:0">What you'll learn</h3>

        <div class="material-list">
            ${c.lessons.length ? c.lessons.map((l, i) => `
                <div class="material">
                    <span>${i + 1}. ${esc(l)}</span>
                    <span>▶</span>
                </div>
            `).join("") : '<div class="material"><span>Lesson outline coming soon.</span></div>'}
        </div>

        <button id="enrolBtn" class="btn btn-primary" ${disabled}>${label}</button>
    `);

    $("#enrolBtn").addEventListener("click", () => {
        if (en && en.status === "Approved") {
            showMaterials(id);
            return;
        }

        if (!currentUser) {
            closeModal();
            authForm("signup");
            notify("Create an account to enrol.");
            return;
        }

        if (currentUser.role !== "student") {
            notify("Please use a student account to enrol.");
            return;
        }

        paymentForm(c);
    });
}

function expiryValid(value) {
    const m = /^(0[1-9]|1[0-2])\/(\d{2})$/.exec(value);
    if (!m) return false;
    const now = new Date();
    const year = 2000 + Number(m[2]);
    const month = Number(m[1]);
    return year > now.getFullYear() || (year === now.getFullYear() && month >= now.getMonth() + 1);
}

function paymentForm(c) {
    openModal(`
        <span class="eyebrow">SECURE CHECKOUT · DEMO</span>
        <h2 id="modalTitle">Complete your enrolment</h2>
        <p class="sub">Review your course and enter the demo payment details below.</p>

        <div class="course-summary">
            <span>${esc(c.title)}</span>
            <strong>${money(c.fee)}</strong>
        </div>

        <form id="paymentForm">
            <div class="field">
                <label for="p-name">Name on card</label>
                <input id="p-name" name="cardname" required placeholder="Student name" autocomplete="off">
            </div>

            <div class="field">
                <label for="p-card">Card number (demo)</label>
                <input id="p-card" name="card" inputmode="numeric" pattern="[0-9]{16}" maxlength="16" required placeholder="16 digit demo number" autocomplete="off">
            </div>

            <div style="display:flex;gap:12px">
                <div class="field" style="flex:1">
                    <label for="p-exp">Expiry (MM/YY)</label>
                    <input id="p-exp" name="expiry" required pattern="(0[1-9]|1[0-2])/[0-9]{2}" placeholder="MM/YY" autocomplete="off">
                </div>

                <div class="field" style="flex:1">
                    <label for="p-cvv">CVV</label>
                    <input id="p-cvv" name="cvv" required inputmode="numeric" pattern="[0-9]{3,4}" maxlength="4" placeholder="123" autocomplete="off">
                </div>
            </div>

            <button class="btn btn-primary" type="submit">Pay ${money(c.fee)} &amp; enrol</button>
        </form>

        <p class="secure-note">🔒 Demo only — no real payment is processed and card details are never sent to the server. Do not enter real card details.</p>
    `);

    $("#paymentForm").addEventListener("submit", async e => {
        e.preventDefault();

        if (!expiryValid(e.target.elements.expiry.value)) {
            notify("This card has expired. Check the expiry date.");
            return;
        }

        const submit = e.target.querySelector("button[type=submit]");
        submit.disabled = true;

        try {
            // Only the course id goes to the server; the demo card fields stay in the browser.
            const { data, status } = await post("student/enroll.php", { course_id: c.id });

            if (status === 401) {
                currentUser = null;
                updateHeader();
                closeModal();
                authForm("login");
                notify("Your session expired. Please sign in again.");
                return;
            }

            if (!data.success) {
                notify(data.message || "Enrolment failed.");
                if (status === 409) await loadEnrolments();
                return;
            }

            await loadEnrolments();
            closeModal();
            notify(data.message);
            myLearning();
        } catch (error) {
            console.error(error);
            notify("Unable to connect to the server.");
        } finally {
            submit.disabled = false;
        }
    });
}

function showMaterials(id) {
    const c = courses.find(x => x.id === id);
    const en = enrolmentFor(id);

    if (!c || !en || en.status !== "Approved") {
        notify("Materials unlock once your enrolment is approved.");
        return;
    }

    openModal(`
        <span class="eyebrow">MY LEARNING</span>
        <h2 id="modalTitle">${esc(c.title)}</h2>
        <p class="sub">You're enrolled! Your course materials are now unlocked.</p>

        <div class="course-summary">
            <span>Enrolment status</span>
            <strong style="color:var(--green)">✓ Approved</strong>
        </div>

        <div class="material-list">
            ${c.lessons.map((l, i) => `
                <div class="material">
                    <span>📘 ${esc(l)}</span>
                    <a href="#" data-lesson="${i}">Open lesson ↗</a>
                </div>
            `).join("")}
        </div>

        <p class="secure-note">Lesson links are sample learning resources for this website demo.</p>
    `);

    $("#modalContent").querySelectorAll("[data-lesson]").forEach(a => {
        a.addEventListener("click", e => {
            e.preventDefault();
            notify("Sample lesson: " + c.lessons[Number(a.dataset.lesson)]);
        });
    });
}

async function myLearning() {
    if (!currentUser) {
        authForm("login");
        return;
    }

    if (currentUser.role === "admin") {
        window.location.href = API + "admin/dashboard.php";
        return;
    }

    await loadEnrolments();
    const firstName = esc(currentUser.name.split(" ")[0]);

    if (!enrolments.length) {
        openModal(`
            <span class="eyebrow">YOUR LEARNING SPACE</span>
            <h2 id="modalTitle">Welcome, ${firstName}!</h2>
            <p class="sub">You haven't enrolled in a course yet. Explore the course catalogue to get started.</p>
            <button class="btn btn-primary" id="browseBtn">Explore courses →</button>
            <button class="btn btn-ghost" id="signOutBtn">Sign out</button>
        `);

        $("#browseBtn").addEventListener("click", () => {
            closeModal();
            location.hash = "courses";
        });
        $("#signOutBtn").addEventListener("click", signOut);
        return;
    }

    openModal(`
        <span class="eyebrow">YOUR LEARNING SPACE</span>
        <h2 id="modalTitle">My courses</h2>
        <p class="sub">Pick up where you left off. Courses open once the admin approves your enrolment.</p>

        <div class="material-list">
            ${enrolments.map(e => `
                <div class="material">
                    <span class="meta">📚 ${esc(e.title)}<small>${esc(e.duration)}</small></span>
                    ${e.status === "Approved"
                        ? `<a href="#" data-open="${e.course_id}">Open →</a>`
                        : `<span class="badge ${esc(e.status)}">${esc(e.status)}</span>`}
                </div>
            `).join("")}
        </div>

        <button class="btn btn-ghost" id="signOutBtn">Sign out</button>
    `);

    $("#modalContent").querySelectorAll("[data-open]").forEach(a => {
        a.addEventListener("click", e => {
            e.preventDefault();
            showMaterials(Number(a.dataset.open));
        });
    });
    $("#signOutBtn").addEventListener("click", signOut);
}

/* ---------- wiring ---------- */

$("#courseGrid").addEventListener("click", e => {
    const b = e.target.closest("[data-course]");
    if (b) courseDetails(Number(b.dataset.course));
});

$("#searchInput").addEventListener("input", renderCourses);
$("#categoryFilter").addEventListener("change", renderCourses);

$("#accountBtn").addEventListener("click", () =>
    currentUser ? myLearning() : authForm("signup")
);

$("#closeModal").addEventListener("click", closeModal);

$("#modalBackdrop").addEventListener("click", e => {
    if (e.target.id === "modalBackdrop") closeModal();
});

document.addEventListener("keydown", e => {
    if (e.key === "Escape") closeModal();
});

loadCourses();
loadSession();
