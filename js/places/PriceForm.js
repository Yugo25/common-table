// Author: Teammate A
import { make, emit } from "../lib/ui.js";
import { apiGet, apiPost } from "../lib/api.js";

export function PriceForm() {

	// search input , useful as there are many places
	const searchInput = make("input", { type: "search", placeholder: "Search name or street", oninput: fill }, []);


	// <select name="place_id">
	const placeSelect = make("select", { name: "place_id" }, []);

	//<input type="number" step="0.01" min="0.01" max="100" placeholder="4.50">
    const priceInput = make("input", { name: "price", type: "number", step: "0.01", min: "0.01", max: "100", placeholder: "4.50" }, []);

    const messageBox = make("p", {}, []);

	let places = [];

	const form = make("form", { onsubmit: save }, [
        "Place ", searchInput, placeSelect,
        " Price $", priceInput,
        " ",
		make("button", { type: "submit" }, ["Report price"]),
        messageBox
    ]);


	 async function load() {

        const reply = await apiGet("api/places.php");

        if (!reply.body.ok) {
            messageBox.textContent = reply.body.error;
            return;
        }


		places = reply.body.places.filter(function (place) {

            return place.type !== "microwave" && place.type !== "water";
        });

        fill();
    }

	function fill() {


        const text = searchInput.value.trim().toLowerCase();

        placeSelect.replaceChildren(); // empty the previous

        for (const place of places) {
			
			
            let label;

			if (place.detail) { // has 
				label = place.name + " — " + place.detail;
			} 
			else { //no 
				label = place.name;
			}

			
            if (label.toLowerCase().includes(text)) {
                placeSelect.append(make("option", { value: place.id }, [label]));
            }
        }
    }

	// preventDefault , so it does not refresh the whole page
	 async function save(e) {
        e.preventDefault();

        const placeId = Number(placeSelect.value);


        const reply = await apiPost("api/add_price.php", { place_id: placeId, price: priceInput.value });

        if (reply.status === 401) {
            messageBox.replaceChildren("Log in first: ",
				make("a", { href: "login.html" }, ["log in"])
			);
        }
		else if (!reply.body.ok) {

            messageBox.textContent = reply.body.error;
        }
		else {
			// ok
            messageBox.textContent = "Thanks, price saved.";
            priceInput.value = "";
            emit("priceAdded", placeId);
        }
    }

    document.addEventListener("placeAdded", load);

    load();
    return form;

}
