// Author: Teammate A
import { make } from "../lib/ui.js";
import { apiPost } from "../lib/api.js";

export function LoginForm() {
	
    const emailInput = make("input", { name: "email", type: "email", required: "", placeholder: "you@mail.mcgill.ca" }, []);
	
    const passwordInput = make("input", { name: "password", type: "password", required: "" }, []);
	
    const messageBox = make("p", {}, []);

    const form = make("form", { onsubmit: logIn }, [
        make("p", {}, ["Email ", emailInput]),
        make("p", {}, ["Password ", passwordInput]),
        make("button", { type: "submit" }, ["Log in"]),
        messageBox,
        make("p", {}, ["No account? ", make("a", { href: "register.html" }, ["Register"])])
    ]);

    async function logIn(e) {
		
        e.preventDefault();

        const reply = await apiPost("api/login.php", {
            email: emailInput.value,
            password: passwordInput.value
        });

        if (reply.body.ok) {
			// ok 
            location.href = "places.html";
        } 
		else if (reply.status === 401) {
            messageBox.textContent = "Wrong email or password.";
        } 
		else { 
            messageBox.textContent = reply.body.error;
        }
    }

    return form;
}
