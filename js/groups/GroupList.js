// Author: Yugo Kawamura
import { apiGet, apiPost } from "../lib/api.js";
import { make } from "../lib/ui.js";

export function GroupList() {

    // make html element
    const box = make("div", {}, [
        "Loading groups..."
    ]);

    // join group
    async function joinGroup(groupId) {
        const reply = await apiPost("api/join_group.php", {
            group_id: groupId
        });

        // if failed to join group
        if (!reply.body.ok) {
            alert(reply.body.error || "Failed to join group");
            return;
        }

        // successfully join the group
        alert("Successfully joined the group");

        // renew the group cards
        await load();
    }

    // leave group, only for not-host users
    async function leaveGroup(groupId) {
        const reply = await apiPost("api/leave_group.php", {
            group_id: groupId
        });

        // if failed to leave group
        if (!reply.body.ok) {
            alert(reply.body.error || "Failed to leave group");
            return;
        }

        // if successfully leave group
        alert("Successfully left group");
        await load();
    }

    // cancel group, only for host user
    async function cancelGroup(groupId) {
        // confirm user 
        if (!confirm("Are you sure you want to cancel this group?")) {
            return;
        }

        const reply = await apiPost("api/cancel_group.php", {
            group_id: groupId
        });

        // if fail to cancel the group
        if (!reply.body.ok) {
            alert(reply.body.error || "Failed to cancel group");
            return;
        }

        // if successfully cancel the group
        alert("Group cancelled successfully");
        await load();
    }

    async function reportGroup(groupId) {
        const reason = prompt("Why are you reporting this group?");

        // if user click cancel
        if (reason === null) {
            return;
        }

        // check if the reason if empty
        if (reason.trim() === "") {
            alert("Please enter a reason");
            return;
        }

        // check if the reason is >500
        if (reason.trim().length > 500) {
            alert("Reason must be 500 characters or fewer.");
            return;
        }

        const reply = await apiPost("api/report_group.php", {
            group_id: groupId,
            reason: reason.trim()
        });

        // if fail to send the report
        if (!reply.body.ok) {
            alert(reply.body.error || "Failed to report group");
            return;
        }

        alert("Report submitted successfully");
    }

    // get today's date in montreal
    function getDate(date) {
        const parts = new Intl.DateTimeFormat("en-US", {
            timeZone: "America/Toronto",
            year: "numeric",
            month: "2-digit",
            day: "2-digit"
        }).formatToParts(date);

        const year = parts.find(part => part.type === "year").value;
        const month = parts.find(part => part.type === "month").value;
        const day = parts.find(part => part.type === "day").value;

        return `${year}-${month}-${day}`;
    }

    // get the category which the group belongs to
    function getDayCategory(startsAt) {
        const today = getDate(new Date());

        // calculate tomorrow
        const tomorrowDate = new Date(`${today}T12:00:00Z`);
        tomorrowDate.setUTCDate(tomorrowDate.getUTCDate() + 1);

        const tomorrow = tomorrowDate.toISOString().slice(0, 10);
        const groupDate = startsAt.slice(0, 10);

        if (groupDate === today) {
            return "today";
        }

        if (groupDate === tomorrow) {
            return "tomorrow";
        }

        return "upcoming";
    }

    // load group info
    async function load() {
        // get group info
        const reply = await apiGet("api/groups.php");

        // clear the html element
        box.replaceChildren();

        // if failed to get group info
        if (!reply.body.ok) {
            box.append(
                make("p", {}, [
                    reply.body.error || "Failed to load groups"
                ])
            );
            return;
        }

        // if successfully get the group info
        const groups = reply.body.groups;

        // if group info is empty
        if (groups.length === 0) {
            box.append(
                make("p", {}, [
                    "No available groups."
                ])
            );
            return;
        }

        // divide groups into day categories
        const categorizedGroups = {
            today: [],
            tomorrow: [],
            upcoming: []
        };

        for (const group of groups) {
            const category = getDayCategory(group.starts_at);
            categorizedGroups[category].push(group);
        }

        for (const category of ["today", "tomorrow", "upcoming"]) {
            
            const dayGroups = categorizedGroups[category];

            // skip empty categories
            if (dayGroups.length === 0) {
                continue;
            }

            // create a heading for the category
            const heading = make("h2", {class: "group-day-heading"}, [category.toUpperCase()]);

            box.append(heading);

            for (const group of dayGroups) {

                // buttons for each action
                let button;
                let action;

                if (group.is_host) {
                    // cancel button for host
                    button = make("button", {type: "button"}, ["Cancel Group"]);
                    action = cancelGroup;
                } else if (group.is_member) {
                    // leave button for member
                    button = make("button", {type: "button"}, ["Leave Group"]);
                    action = leaveGroup;
                } else if (group.member_count >= group.max_people) {
                    // cannot join if it is full
                    button = make("button", {type: "button", disabled: true}, ["Group Full"]);
                } else {
                    // join button for non members 
                    button = make("button", {type: "button"}, ["Join Group"]);
                    action = joinGroup;
                }

                // if some action is set
                if (action) {
                    button.addEventListener("click", () => {
                        // prevent additional click while the action
                        button.disabled = true;

                        action(group.id)
                            .catch(error => {
                            console.error(error);
                            alert("Unable to process request.");
                            })
                            .finally(() => {
                                // activate the button after the action done
                                button.disabled = false;
                        });
                    });
                }

                // create a report button
                const reportButton = make("button", {type: "button", class: "report-button"}, ["Report"]);

                reportButton.addEventListener("click", () => {

                    // prevent duplicate click
                    reportButton.disabled = true;
                    
                    reportGroup(group.id)
                        .catch(error => {
                            console.error(error);
                            alert("Unable to report group");
                        })
                        .finally(() => {
                            reportButton.disabled = false;
                        });
                });

                // create a card for this group
                const card = make("article", {class: "group-card"}, [
                    make("h2", {}, [group.topic || "Meal Group"]),
                    make("p", {}, ["Place: " + group.place_name]),
                    make("p", {}, ["Date & Time: " + group.starts_at]),
                    make("p", {}, ["Members: " + group.member_count + "/" + group.max_people]),
                    make("p", {}, ["Meeting point: " + (group.meeting_point || "Not specified")]),
                    button,
                    reportButton
                ]);

                box.append(card);
            }
        }
    }

    // load group and deal with failed case
    load().catch(error => {
        console.error(error);
        box.replaceChildren(
            make("p", {}, ["Unable to load groups."])
        );
    });

    // refresh group list if it is changed
    document.addEventListener("groups:changed", () => {
        load().catch(error => {
            console.error(error);
            box.textContent = "Unable to refresh groups.";
        });
    });

    return box;
}