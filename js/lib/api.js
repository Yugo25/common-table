// Author: Teammate A
// Modified by: Teammate B

// helpers ... make the component backend api call easier 

export async function apiGet(url) {
	
	const response = await fetch (url); 
	return readReply(response);
	
}

export async function apiDelete(url) {
	const response = await fetch(url, {
		method: "DELETE"
	})
	return readReply(response)
}

export async function apiPost(url , data){

		const response = await fetch(url , {
			method : "POST",
			body : new URLSearchParams(data)
		});
		
		return readReply(response);
}

async function readReply(response) {
	
	let body;

    try {
        body = await response.json();
    } 
	catch {
        body = { ok: false, error: "bad reply from server" };
    }

    return { status: response.status, body: body };
}
