// Author: Teammate A
import { make } from "../lib/ui.js";
import { apiPost } from "../lib/api.js";

export function RegisterForm() {
	
    const emailInput = make("input", { name: "email", type: "email", required: "", placeholder: "you@mail.mcgill.ca" }, []);
	
    const passwordInput = make("input", { name: "password", type: "password", required: "", minlength: "8" }, []);
	
    const messageBox = make("p", {}, []);

    const form = make("form", { onsubmit: register }, [
	
        make("p", {}, ["McGill email ", emailInput]),
		
        make("p", {}, ["Password (8+ characters) ", passwordInput]),
		
        make("button", { type: "submit" }, ["Create account"]),
        messageBox,
		
        make("p", {}, ["Have an account? ", make("a", { href: "login.html" }, ["Log in"])])
    ]);

    async function register(e) {
        e.preventDefault();

        const fields = {
            email: emailInput.value,
            password: passwordInput.value
        };

        const reply = await apiPost("api/register.php", fields);

        if (!reply.body.ok) {
            messageBox.textContent = reply.body.error;
            return;
        }

        const loginReply = await apiPost("api/login.php", fields);

        if (loginReply.body.ok) {
			//ok
            location.href = "places.html";
        } 
		
		else {
            location.href = "login.html";
        }
    }

    return form;
}
