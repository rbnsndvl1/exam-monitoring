
const joinForm = document.getElementById("joinForm");
const joinButton = document.getElementById("joinButton");
const message = document.getElementById("message");

const joinSection = document.getElementById("joinSection");
const examSection = document.getElementById("examSection");

const displayName = document.getElementById("displayName");
const displayExamTitle = document.getElementById("displayExamTitle");
const examStatus = document.getElementById("examStatus");
const examMessage = document.getElementById("examMessage");
const startButton = document.getElementById("startButton");
const finishExamButton = document.getElementById("finishExamButton");
const returnToLoginButton = document.getElementById("returnToLoginButton");


// Display the student's examination details
function showExamDetails(data) {

    joinSection.hidden = true;
    examSection.hidden = false;

    displayName.textContent = data.student_name;
    displayExamTitle.textContent = data.exam_title;

    if (data.exam_finished) {
        examStatus.textContent = "Examination completed";
        startButton.textContent = "Examination Completed";
        startButton.disabled = true;
        finishExamButton.hidden = true;
        returnToLoginButton.hidden = false;

    } else if (data.exam_started) {
        examStatus.textContent = "Examination in progress";
        startButton.textContent = "Examination Started";
        startButton.disabled = true;
        finishExamButton.hidden = false;
        returnToLoginButton.hidden = true;

    } else {
        examStatus.textContent = "Ready to start";
        startButton.textContent = "Start Examination";
        startButton.disabled = false;
        finishExamButton.hidden = true;
        returnToLoginButton.hidden = true;
    }
}


// Check for an existing student session when popup opens
async function checkExistingSession() {

    const data = await chrome.storage.local.get([
        "is_joined",
        "student_name",
        "exam_title",
        "google_form_url",
        "exam_started",
        "exam_finished"
    ]);

    if (
        data.is_joined &&
        data.student_name &&
        data.exam_title &&
        data.google_form_url
    ) {
        showExamDetails(data);
    } else {
        joinSection.hidden = false;
        examSection.hidden = true;
    }
}


// Join Examination
joinForm.addEventListener("submit", async function(event) {

    event.preventDefault();

    const fullName = document.getElementById("fullName").value.trim();
    const email = document.getElementById("email").value.trim();
    const examCode = document.getElementById("examCode").value.trim();

    if (!fullName || !email || !examCode) {
        message.style.color = "red";
        message.textContent = "Please complete all fields.";
        return;
    }

    joinButton.disabled = true;
    joinButton.textContent = "Joining...";
    message.textContent = "";

    try {

        const response = await fetch(
            "http://localhost/exam-monitoring/api/join_exam.php",
            {
                method: "POST",
                headers: {
                    "Content-Type": "application/json"
                },
                body: JSON.stringify({
                    full_name: fullName,
                    email: email,
                    exam_code: examCode
                })
            }
        );

        const data = await response.json();

        if (!response.ok || !data.success) {
            throw new Error(data.message || "Unable to join examination.");
        }

        // Save the student's examination session
        await chrome.storage.local.set({
            student_id: data.student_id,
            session_id: data.session_id,
            exam_id: data.exam_id,
            exam_title: data.exam_title,
            google_form_url: data.google_form_url,
            student_name: fullName,
            student_email: email,
            exam_started: false,
            exam_finished: false,
            is_joined: true
        });

        showExamDetails({
            student_name: fullName,
            exam_title: data.exam_title
        });

    } catch (error) {

        message.style.color = "red";
        message.textContent = error.message;

        joinButton.disabled = false;
        joinButton.textContent = "Join Examination";
    }
});


// Start Examination
startButton.addEventListener("click", async function() {

    startButton.disabled = true;
    startButton.textContent = "Starting...";
    examMessage.textContent = "";

    try {

        const data = await chrome.storage.local.get([
            "session_id",
            "google_form_url"
        ]);

        if (!data.session_id || !data.google_form_url) {
            throw new Error("Examination session or link not found.");
        }

        // Start the examination in the database
        const response = await fetch(
            "http://localhost/exam-monitoring/api/start_exam.php",
            {
                method: "POST",
                headers: {
                    "Content-Type": "application/json"
                },
                body: JSON.stringify({
                    session_id: data.session_id
                })
            }
        );

        const result = await response.json();

        if (!response.ok || !result.success) {
            throw new Error(
                result.message || "Unable to start examination."
            );
        }

        // Open Google Forms in an inactive tab first
        const examTab = await chrome.tabs.create({
            url: data.google_form_url,
            active: false
        });

        // Save the examination tab and monitoring state
        await chrome.storage.local.set({
            exam_started: true,
            exam_tab_id: examTab.id
        });

        // Activate the examination tab
        await chrome.tabs.update(examTab.id, {
            active: true
        });

    } catch (error) {

        examMessage.style.color = "red";
        examMessage.textContent = error.message;

        startButton.disabled = false;
        startButton.textContent = "Start Examination";

    }

});

finishExamButton.addEventListener("click", async () => {
    const data = await chrome.storage.local.get(["session_id"]);

    const response = await fetch(
        "http://localhost/exam-monitoring/api/finish_exam.php",
        {
            method: "POST",
            headers: {
                "Content-Type": "application/json"
            },
            body: JSON.stringify({
                session_id: data.session_id
            })
        }
    );

    const result = await response.json();

    if (result.success) {
        await chrome.storage.local.set({
            exam_started: false,
            exam_finished: true
        });

        examStatus.textContent = "Examination completed";
        examMessage.textContent = "Your examination has been submitted.";
        finishExamButton.hidden = true;
        startButton.disabled = true;
        returnToLoginButton.hidden = false;
    } else {
        examMessage.textContent = result.message;
    }
});

returnToLoginButton.addEventListener("click", async () => {

    // Clear the previous examination session
    await chrome.storage.local.clear();

    // Hide the examination section
    document.getElementById("examSection").hidden = true;

    // Show the join examination section
    document.getElementById("joinSection").hidden = false;

});

// Initialize extension popup
checkExistingSession();
// Check whether the teacher has ended the examination
setInterval(checkSessionStatus, 5000);

async function checkSessionStatus() {

    const data = await chrome.storage.local.get([
        "session_id",
        "exam_started",
        "exam_finished"
    ]);

    if (!data.session_id || !data.exam_started || data.exam_finished) {
        return;
    }

    try {

        const response = await fetch(
            "http://localhost/exam-monitoring/api/check_session.php",
            {
                method: "POST",
                headers: {
                    "Content-Type": "application/json"
                },
                body: JSON.stringify({
                    session_id: data.session_id
                })
            }
        );

        const result = await response.json();

        if (result.success && result.status === "disconnected") {

            await chrome.storage.local.set({
                exam_started: false,
                exam_finished: true,
                exam_terminated: true
            });

            examStatus.textContent = "Examination ended by teacher";
            examMessage.textContent = "Your examination session has been terminated.";
            startButton.disabled = true;
            finishExamButton.hidden = true;
            returnToLoginButton.hidden = false;

        }

    } catch (error) {
        console.error("Unable to check examination status:", error);
    }
}