// Author: Teammate A
// Modified by: Teammate B
import { make } from "../lib/ui.js";
import { apiDelete, apiGet, apiPost } from "../lib/api.js";

const TYPES = [
	["", "All"],
	["cafe", "Cafés"],
	["fast_food", "Fast food"],
	["restaurant", "Restaurants"],
	["depanneur", "Dépanneurs"],
	["microwave", "Microwaves"],
	["water", "Water fountains"],
	["vending", "Vending machines"]
];

const TYPE_IMAGES = {
	"": {
		filter_icon: "./img/types/food.jpg",
	},
	cafe: {
		table_icon: "./img/icons/cup-hot.svg",
		filter_icon: "./img/types/cafe.jpg"
	},
	fast_food: {
		table_icon: "./img/icons/egg-fried.svg",
		filter_icon: "./img/types/fast_food.jpg",
	},
	restaurant: {
		table_icon: "./img/icons/shop.svg",
		filter_icon: "./img/types/restaurant.jpg",
	},
	depanneur: {
		table_icon: "./img/icons/basket.svg",
		filter_icon: "./img/types/depanneur.jpg",
	},
	microwave: {
		table_icon: "./img/icons/fire.svg",
		filter_icon: "./img/types/microwave.jpg",
	},
	water: {
		table_icon: "./img/icons/droplet-fill.svg",
		filter_icon: "./img/types/water.jpg",
	},
	vending: {
		table_icon: "./img/icons/cup-straw.svg",
		filter_icon: "./img/types/vending.jpg",
	}
};

// can use the extra for the table 
// useful for favorite and other componenet etc 
export function PlaceList(extraColumns) {


	let shown = 25;
	let type = "";
	let places = [];
	let prices = {};
	let favorites = [];
	let error = "";

	//make <select onchange="XXXX" > </tag>
	// with all the type as <option value="XXX"> the inner childs .. 
	const filter = make("select" , {onchange : changeType}  , TYPES. map(
		function (t) {

			return make("option" , {value : t [0]} , [t[1]]); 
		}
	)
	);

	// a table div box , no attribute 
	const tableBox = make("div", {}, []);



	// the  image as decoration 
	const typeImage = make("img", { class: "type-image", src: "img/types/food.jpg", alt: "" }, []);

	const typeCaption = make("figcaption", {}, ["All"]); // make a caption for <figure>

	//<figure>
	const typePhoto = make("figure", { class: "type-photo" }, [typeImage, typeCaption]);

	// use check box input tag -> useful for filter the favorites 
	const favoritesOnly = make("input", { type: "checkbox", onchange: changeFavoritesOnly }, []);
	const favoritesLabel = make("label", { class: "favorites-only" }, [favoritesOnly, " Favorites only"]);
	
	//const filterRow = make("div", { class: "filter-row" }, [filter, typePhoto]);
    const filterRow = make("div", { class: "filter-row" }, [filter, favoritesLabel, typePhoto]); // include the favoritesLabel as well

	//FIXME: box need to be after filterRow, tableBox to hold them 
	// no attribute, hold the previous filter and the tableBox
	const box = make("div", {}, [filterRow, tableBox]);

	function changeType(e) { 
		type = e.target.value; // the <option value="xxx">
		shown = 25; //reset page  number 

		typeImage.src = TYPE_IMAGES[type].filter_icon; // change image as well when update selected 
		typeCaption.textContent = e.target.selectedOptions[0].textContent; // Frame as well 

		load();
	}
	
	
	function changeFavoritesOnly() {
		shown = 25;
		load(); // load imidiatly when click check box 
	}

	async function load() {

		const placeReply = await apiGet("api/places.php?type=" + type);
		const priceReply = await apiGet("api/prices.php");
		
		const favoritesReply = await apiGet("api/favorites.php")

		if (placeReply.body.ok) {
			places = placeReply.body.places;
			error = "";
		} 
		else {
			places = [];
			error = placeReply.body.error;
		}

		prices = {};  // reset 

		let priceList = [];

		/*
			body look like this 

			{
				"ok": true,
				"prices": [
					{
						"place_id": 1,
						"median": 4.5,
						"count": 1,
						"last_reported": "2026-11-17 02:37:46"
					}
				]
			}
			*/
		if (priceReply.body.ok) {
			priceList = priceReply.body.prices;
		}


		for (const curPrice of priceList) {
			const placeId = curPrice.place_id;

			prices[placeId] = curPrice;
		}

		console.debug(favoritesReply)
		if (favoritesReply.body.ok) {
			favorites = favoritesReply.body.placeIds
		}
		
		// modified by Teammate A added after Teammate B's mofiidcation
		//if (type === "favorites") {
		//	places = places.filter(function (place) {
		//		return favorites.includes(place.id);
		//	});
		//}  // discard the older idea of let favorite be a type 
		
		// now use check box 
		if (favoritesOnly.checked) {
			places = places.filter(function (place) {
				return favorites.includes(place.id);
			});
		}
		
		draw();
	}

	function draw() {
		if (error !== "") {
			tableBox.replaceChildren(make("p", {}, [error]));
		} 

		else if (places.length === 0) {
			tableBox.replaceChildren(make("p", {}, ["No places found."]));
		} 
		// good case : 
		else {
			const parts = [makeTable()];

			// only do pages inside front end side , backend php still hand in all the thing anyway ... 
			// not real pageable but fine for this project 
			if (places.length > shown) {
				parts.push(make("button", { onclick: showMore }, ["Show more places (" + (places.length - shown) + " left)"]));
			}

			tableBox.replaceChildren(...parts);
		}

		function showMore() {
			shown = shown + 25;
			draw();
		}
	}



	function makeTable() {

		const headerCells = [
			make("th", {}, [
				make(
					"span", 
					{
						hidden: true
					},
					["Favorite"]
				)
			]),
			make("th", {}, ["Name"]),
			make("th", {}, ["Where"]),
			make("th", {}, ["Price"])
		];


		// add more features 
		for (const column of extraColumns) {
			headerCells.push(make("th", {}, [column.title]));
		}

		return make("table", {}, [
			make("thead", {}, [make("tr", {}, headerCells)]),

			// only build the first shown row 
			make("tbody", {}, places.slice(0, shown).map(makeRow))

		]);
	}




	function makeRow(place) {

		let where = place.detail ?? "";

		if (place.building !== null) {
			where = place.building + ", " + where;
		}

		let priceText = "No price yet";
		const price = prices[place.id];

		if (place.type === "microwave" || place.type === "water") {
			priceText = "";
		} 
		else if (price) {
			const word = price.count === 1 ? "report" : "reports";
			priceText = "$" + price.median.toFixed(2) + " (" + price.count + " " + word + ")";
		}

		const isFavoriteSelected = favorites.some((favoritePlaceId) => favoritePlaceId === place.id);
		const imgSrc = isFavoriteSelected ? "./img/favorites/favorite_on.svg" : "./img/favorites/favorite_off.svg"
		const favoriteImg = make(
			"img",
			{
				src:imgSrc,
				"data-is-selected": isFavoriteSelected.toString(),
				alt: "Add a favorite",
			},
			[]
		)
		favoriteImg.addEventListener("click", async (_) => {
			let newImgSrc
			let newIsSelected
			let resp
			if (favoriteImg.dataset.isSelected === "true") {
				newImgSrc = "./img/favorites/favorite_off.svg"
				newIsSelected = "false"
				// resp = await apiDelete("api/remove_favorite.php?place_id=" + place.id)  // switch from DELETE to POST (Teammate A )
				resp = await apiPost("api/remove_favorite.php", { place_id: place.id })
			}
			else {
				newImgSrc = "./img/favorites/favorite_on.svg"
				newIsSelected = "true"
				resp = await apiPost(
					 "api/add_favorite.php",
					{ place_id: place.id, }
				)
			}
			switch(resp.status) {
				case 200: {
					console.debug(resp.body)
					favoriteImg.src = newImgSrc
					favoriteImg.dataset.isSelected = newIsSelected
					break;
				}
				case 401: {
					alert("Log in to save favorites")
					break
				}
				default: {
					console.debug(resp.body)
					break
				}
			}

		})

		const favoriteButton = make(
			"td", 
			{
				class: "favorite-button"
			}, 
			[
				favoriteImg
			]
		)

		const cells = [
			favoriteButton,
			make("td", {}, [
				make(
					"img", 
					{
						src: TYPE_IMAGES[place.type].table_icon,
					}, 
					[]
				),
				" " + place.name
			]),
			make("td", {}, [
				make("a", {
					href: "https://www.openstreetmap.org/?mlat=" + place.lat + "&mlon=" + place.lon + "#map=19/" + place.lat + "/" + place.lon,
					target: "_blank"
				}, [where])
			]),
			make("td", {}, [priceText])
		];

		//  add more features :
		for (const column of extraColumns) {
			cells.push(make("td", {}, [column.makeCell(place)]));
		}

		//used for when we retrieve ids at init
		return make("tr", {}, cells);
	}

	document.addEventListener("priceAdded", load); // the priceAdded
	document.addEventListener("placeAdded", load);// the placeAdd 



	load();
	return box;

}
