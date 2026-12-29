// Author: Teammate A
import { make } from "../lib/ui.js";
import { apiGet } from "../lib/api.js";



export function ServerStatus() {
	
	// send request to backend -> only work when it is admin login as php check who 
	
    const button = make("button", { onclick: check }, ["Check servers"]);
    const resultBox = make("div", {}, []);
    const box = make("div", {}, [button, resultBox]);

	 async function check() {
		 // after click button 
		 
        button.disabled = true;
        resultBox.replaceChildren(make("p", {}, ["Checking…"]));

		// call get result 
        const reply = await apiGet("api/overpass_status.php");

        button.disabled = false;

        if (!reply.body.ok) {
            resultBox.replaceChildren(make("p", {}, [reply.body.error]));
            return;
        }

        resultBox.replaceChildren(makeTable(reply.body.servers));
    }

	    function makeTable(servers) {
        return make("table", {}, [
            make("thead", {}, [
                make("tr", {}, [
                    make("th", {}, ["Server"]),
                    make("th", {}, ["Status"])
                ])
            ]),
            make("tbody", {}, servers.map(makeRow))
        ]);
    }

    function makeRow(server) {
        return make("tr", {}, [
            make("td", {}, [server.server]),
            make("td", { "data-status": server.status }, [server.status])
        ]);
    }

    return box;
}
