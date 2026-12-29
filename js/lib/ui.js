// Author: Teammate A
// helpers 

// make () :
// build one html element 
// say which elem do u want (the tag) , what attribues it has (for that tag )and what goes inside it (can have plain text or children )
// children here can be the return of another make() 
// -> first param just a string 
// -> second param an js object 
// -> third param is an array : as when nothing just empty [] , when there are more : each item can be anything 
export function make(tagName , attributes , children){
	
	const newElement = document.createElement(tagName); 
	
	for( const entry of Object.entries(attributes) ){
		const key = entry[0];
		const value = entry[1]; 
		
		if(key.startsWith("on")) {
			newElement.addEventListener(key.slice(2)  ,value); 
		}
		else{
			newElement.setAttribute(key , value); 
		}
	}
	
	for( const child of children){
		
		newElement.append(child); 
	}
	
	return newElement; 
}


//emit()   announce something
// fires a message called name, carrying data
export function emit (eventName , data) {
	
	
	document.dispatchEvent(  new CustomEvent(eventName, { detail: data })    );

}

