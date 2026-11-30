
// Check whether the student has an active examination
async function getExamSession() {

    const data = await chrome.storage.local.get([
        "is_joined",
        "session_id",
        "exam_started",
        "exam_tab_id"
    ]);

    if (
        !data.is_joined ||
        !data.session_id ||
        !data.exam_started ||
        data.exam_tab_id === undefined
    ) {
        return null;
    }

    return data;
}



// Record a browser activity event
async function recordActivity(eventType, details) {

    const session = await getExamSession();

    if (!session) {
        return;
    }

    console.log("Exam activity detected:", eventType, details);

    try {

        const response = await fetch(
            "http://localhost/exam-monitoring/api/log_activity.php",
            {
                method: "POST",
                headers: {
                    "Content-Type": "application/json"
                },
                body: JSON.stringify({
                    session_id: session.session_id,
                    event_type: eventType,
                    event_details: details
                })
            }
        );

        const result = await response.json();

        if (!response.ok || !result.success) {
            throw new Error(
                result.message || "Unable to save activity."
            );
        }

        console.log("Activity saved to database:", eventType);

    } catch (error) {

        console.error("Activity logging failed:", error.message);

    }

}



// Detect when the active browser tab changes

// Detect when the active browser tab changes
chrome.tabs.onActivated.addListener(async function(activeInfo) {

    const session = await getExamSession();

    if (!session) {
        console.log("No active examination session.");
        return;
    }

    console.log("Activated tab ID:", activeInfo.tabId);
    console.log("Saved exam tab ID:", session.exam_tab_id);

    const examTabId = Number(session.exam_tab_id);
    const activeTabId = Number(activeInfo.tabId);

    if (activeTabId !== examTabId) {

        await recordActivity(
            "TAB_SWITCH",
            "Student switched away from the examination tab."
        );

    } else {

        await recordActivity(
            "FOCUS_REGAINED",
            "Student returned to the examination tab."
        );

    }

});


// Detect when a new browser tab is opened
chrome.tabs.onCreated.addListener(async function(tab) {

    const session = await getExamSession();

    if (!session) {
        return;
    }

    // Ignore the original examination tab
    if (tab.id === session.exam_tab_id) {
        return;
    }

    await recordActivity(
        "NEW_TAB",
        "Student opened a new browser tab during the examination."
    );

});


// Detect when the Chrome window loses or regains focus
chrome.windows.onFocusChanged.addListener(async function(windowId) {

    const session = await getExamSession();

    if (!session) {
        return;
    }

    if (windowId === chrome.windows.WINDOW_ID_NONE) {

        await recordActivity(
            "WINDOW_BLUR",
            "The Chrome browser window lost focus."
        );

    } else {

        await recordActivity(
            "WINDOW_FOCUS",
            "The Chrome browser window regained focus."
        );

    }

});
