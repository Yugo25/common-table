// Author: Teammate A
import { make } from "../lib/ui.js";
import { apiGet, apiPost } from "../lib/api.js";

export function AccountBar() {
	
    const bar = make("p", {}, []);

    async function load() {
		
        const reply = await apiGet("api/me.php");

         if (reply.body.ok) {

			
            console.log("me.php reply:", reply.body);// keep for test 

            bar.replaceChildren(
                "Logged in as " + reply.body.email + " · ",
                make("button", { onclick: logOut }, ["Log out"])
            );

            if (reply.body.is_admin) {
                console.log("admin branch ran"); // keep for test 
                bar.append(" · ", make("a", { href: "admin.html" }, ["Admin"]));
            }

        }
		else {
			
            bar.replaceChildren(
				
                make("a", { href: "login.html" }, ["Log in"]),
                " · ",
                make("a", { href: "register.html" }, ["Register"])
            );
        }
    }

    async function logOut() {
        await apiPost("api/logout.php", {});
		
        location.reload();
    }

    load();
    return bar;
}
