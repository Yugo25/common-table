// Author: Teammate A
import { make, emit } from "../lib/ui.js";
import { apiGet, apiPost } from "../lib/api.js";

const KINDS = [
    ["microwave", "Microwave"],
    ["water", "Water fountain"],
    ["vending", "Vending machine"]
];


export function AddPlaceForm() {
	
	//<select > <option> </option>  ...  </select>
    const typeSelect = make("select", { name: "type" }, KINDS.map(function (kind) {
        return make("option", { value: kind[0] }, [kind[1]]);
    }));
	
	//<select>
    const buildingSelect = make("select", { name: "building" }, []);
	
	//<input>
    const detailInput = make("input", { name: "detail", minlength: "3", maxlength: "60", placeholder: "2nd floor lounge" }, []);
    
	
	const messageBox = make("p", {}, []);

	
    const form = make("form", { onsubmit: save }, [
        "Add a ", typeSelect,
        " in ", buildingSelect,
        " where: ", detailInput,
        " ", 
		
		make("button", { type: "submit" }, ["Add"]),
        messageBox
    ]);
	
	async function load() {
        
		const reply = await apiGet("api/buildings.php");

        if (!reply.body.ok) {
            messageBox.textContent = reply.body.error;
            return;
        }

        buildingSelect.replaceChildren();
        
		for (const building of reply.body.buildings) {
            buildingSelect.append(make("option", { value: building }, [building]));
        }
    }
	
	async function save(e) {
		// again, preventDefault so page does not refresh when submit form 
		
        e.preventDefault();

        const reply = await apiPost("api/add_place.php", {
            type: typeSelect.value,
            building: buildingSelect.value,
            detail: detailInput.value
        });

        if (reply.status === 401) {
            messageBox.replaceChildren("Log in first: ", make("a", { href: "login.html" }, ["log in"]));
        } 
		else if (!reply.body.ok) {
            messageBox.textContent = reply.body.error;
        } 
		
		else { //ok 
            messageBox.textContent = "Thanks, added.";
            detailInput.value = "";
            emit("placeAdded", reply.body.id);
        }
    }

    load();
    return form;
	
}
