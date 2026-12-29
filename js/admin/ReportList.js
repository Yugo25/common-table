// Author: Teammate A
import { make } from "../lib/ui.js";
import { apiGet, apiPost } from "../lib/api.js"; // FIX: apiPost is needed by closeGroup

export function ReportList() {

    const button = make("button", { onclick: load }, ["Load reports"]);
    const resultBox = make("div", {}, []);
    const box = make("div", {}, [button, resultBox]);

    async function load() {
        button.disabled = true;
        const reply = await apiGet("api/group_reports.php"); // do request first 
        button.disabled = false;

        if (!reply.body.ok) {
            resultBox.replaceChildren(make("p", {}, [reply.body.error]));
            return;
        }

        if (reply.body.reports.length === 0) {
            resultBox.replaceChildren(make("p", {}, ["No reports."]));
            return;
        }

        resultBox.replaceChildren(
		make("table", {}, [
            make("thead", {}, [
                make("tr", {}, [
                    make("th", {}, ["Reported"]),
                    make("th", {}, ["Group"]),
                    make("th", {}, ["Place"]),
                    make("th", {}, ["Starts"]),
                    make("th", {}, ["Status"]),
                    make("th", {}, ["Reason"]),
                    make("th", {}, [""]) // FIX: header for the Close group column
                ])
            ]),
            make("tbody", {}, reply.body.reports.map(makeRow))
        ]));
    }

        function makeRow(report) {
        const actionCell = make("td", {}, []);

        if (report.status === "open") {
            actionCell.append(make("button", { onclick: function () { closeGroup(report.group_id); } }, ["Close group"]));
        }

        return make("tr", {}, [
            make("td", {}, [report.created_at]),
            make("td", {}, [report.topic || "Meal Group"]),
            make("td", {}, [report.place_name]),
            make("td", {}, [report.starts_at]),
            make("td", {}, [report.status]),
            make("td", {}, [report.reason]),
            actionCell
        ]);
    }

    async function closeGroup(groupId) {
        if (!confirm("Close this group for everyone?")) {
            return;
        }

        const reply = await apiPost("api/cancel_group.php", { group_id: groupId });

        if (!reply.body.ok) {
            alert(reply.body.error);
            return;
        }

        load();
    }

    // FIX: the end of ReportList() was missing
    return box;
}