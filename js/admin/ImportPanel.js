// Author: Teammate A
import { make } from "../lib/ui.js";
import { apiPost } from "../lib/api.js";

const TYPES = [
    ["cafe", "Cafés"],
    ["fast_food", "Fast food"],
    ["restaurant", "Restaurants"],
    ["depanneur", "Dépanneurs"]
];

// another tag assembler
export function ImportPanel() {

    return make("div", {}, TYPES.map(makeRow));

    function makeRow(typeEntry) {
        const type = typeEntry[0];
        const label = typeEntry[1];

        const result = make("span", {}, []);
		
        const button = make("button", { onclick: runImport }, ["Import " + label]);

		
        async function runImport() {
            button.disabled = true;
            result.replaceChildren(" Importing…");

            const reply = await apiPost("api/import_places.php", { type: type });

            button.disabled = false;

            if (reply.body.ok) {
                result.replaceChildren(" " + reply.body.saved + " saved (from " + reply.body.server + ")");
            } 
			
			else {
                result.replaceChildren(" " + reply.body.error);
            }
        }


		//<p>  <button>...</button> ... <span> result </span> </p>
        return make("p", {}, [button, result]);
    }
}