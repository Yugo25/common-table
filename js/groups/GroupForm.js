// Author: Yugo Kawamura
import { make } from "../lib/ui.js";
import { apiGet, apiPost } from "../lib/api.js";

export function GroupForm() {

    // place element
    const placeSelect = make("select",{
        id: "place-id", 
        name: "place_id", 
        required: true
    }, [
        make("option", {value:""}, ["Select a place"])
    ]);

    // create the form element
    const form = make("form", {id: "group-form"}, [

        // place
        make("label", {for: "place-id"}, ["Place"]),
        placeSelect,

        
        make("div", {class: "form-row"}, [

            // date & Time
            make("div", {class: "form-field"}, [
                make("label", {for: "starts-at"}, ["Date & Time"]),
                make("input", {
                    type: "datetime-local",
                    id: "starts-at",
                    name: "starts_at",
                    required: true
                }, [])
            ]),

            // maximum people
            make("div", {class: "form-field"}, [
                make("label", {for: "max-people"}, ["Maximum People"]),
                make("input", {
                    type: "number",
                    id: "max-people",
                    name: "max_people",
                    min: 2,
                    max: 20,
                    value: 4,
                    required: true
                }, [])
            ])
        ]),

        // topic
        make("label", {for: "topic"}, ["Topic"]),
        make("input", {
            type: "text", 
            id: "topic",
            name: "topic",
            maxlength: 100,
            placeholder: "e.g. Casual Lunch",
            required: true
        }, []),

        // meeting point
        make("label", {for: "meeting-point"}, ["Meeting Point"]),
        make("input", {
            type: "text",
            id: "meeting-point",
            name: "meeting_point",
            maxlength: 200,
            placeholder: "e.g. Main entrance",
            required: true
        }, []),

        // submit button
        make("button", {type: "submit"}, ["Create Group"])
    ]);

    // holiday warning message
    const holidayWarning = make("p", {class: "holiday-warning"}, []);

    // it is hidden by default
    holidayWarning.hidden = true;

    // place the warning below the date input
    const dateInput = form.elements["starts_at"];

    function updateMinDateTime() {
        const now = new Date();

        const parts = new Intl.DateTimeFormat("en-CA", {
            timeZone: "America/Toronto",
            year: "numeric",
            month: "2-digit",
            day: "2-digit",
            hour: "2-digit",
            minute: "2-digit",
            hourCycle: "h23"
        }).formatToParts(now);

        const getPart = type =>
            parts.find(part => part.type === type).value;

        dateInput.min =
            `${getPart("year")}-${getPart("month")}-${getPart("day")}` +
            `T${getPart("hour")}:${getPart("minute")}`;
    }

    updateMinDateTime();

    dateInput.insertAdjacentElement("afterend", holidayWarning);

    // cache holidays by year
    const holidayCache = new Map();

    async function getHolidays(year) {

        // reuse previously fetched data
        if (holidayCache.has(year)) {
            return holidayCache.get(year);
        }

        // request holidays in Canada for the year
        const response = await fetch(`https://nagerholidays.com/api/v4/Holidays/CA/${year}`);

        // if failed to fetch
        if (!response.ok) {
            throw new Error("Failed to fetch holidays");
        }

        const holidays = await response.json();

        // pick up applicable holidays for Quebec
        const quebecHolidays = holidays.filter(holiday =>
            holiday.holidayTypes?.includes("Public") && (
                holiday.nationalHoliday ||
                holiday.subdivisionCodes?.includes("CA-QC")
            )
        );

        holidayCache.set(year, quebecHolidays);

        return quebecHolidays;
    }

    // track the latest date check
    let checkVersion = 0;

    async function checkHoliday() {
        const version = ++checkVersion;

        const selectedDate = dateInput.value.slice(0, 10);

        // reset warning
        holidayWarning.hidden = true;
        holidayWarning.textContent = "";

        if (!selectedDate) {
            return;
        }

        const year = selectedDate.slice(0, 4);

        try {
            const holidays = await getHolidays(year);

            // ignore the result if it is from older date 
            if (version !== checkVersion) {
                return;
            }

            const holiday = holidays.find(item =>
                item.date === selectedDate
            );

            if (holiday) {
                holidayWarning.textContent =
                    `Holiday: ${holiday.name}. ` +
                    "Some restaurants may have different opening hours.";
                holidayWarning.hidden = false;
            }
        } catch (error) {
            console.error("Holiday check failed:", error);

            if (version === checkVersion) {
                holidayWarning.textContent =
                "Holiday information is currently unavailable.";
                holidayWarning.hidden = false;
            }
        }
    }

    // check when the date changes
    dateInput.addEventListener("change", () => {checkHoliday();});

    async function loadPlaces() {

        // get places from backend
        const reply = await apiGet("api/places.php");

        if (!reply.body.ok) {
            throw new Error(reply.body.error || "Failed to load places");
        }

        // pick up only food places
        const foodTypes = ["restaurant", "cafe", "fast_food", "depanneur"];

        const places = reply.body.places.filter(place =>
            foodTypes.includes(place.type)
        );

        // create an option of each place
        for (const place of places) {
            const option = make("option", {value: place.id}, [place.name]);

            placeSelect.append(option);
        }
    }

    // load places whem form is created
    loadPlaces().catch(error => {
        console.error(error);
        placeSelect.replaceChildren(
            make("option", {value: ""}, ["Unable to load places"])
        );
    });

    // submit to backend
    form.addEventListener("submit", async event => {
        event.preventDefault();

        // update the minimum date and time
        updateMinDateTime();

        // check if the selected date is valid
        if (!form.reportValidity()) {
            return;
        }

        // get value from the form
        const placeId = form.elements["place_id"].value;
        const startsAt = form.elements["starts_at"].value.replace("T", " ") + ":00";
        const maxPeople = form.elements["max_people"].value;
        const topic = form.elements["topic"].value.trim();
        const meetingPoint = form.elements["meeting_point"].value.trim();

        // get submit button
        const submitButton = form.querySelector('button[type="submit"]');

        // prevent duplicate submissions
        submitButton.disabled = true;

        try {
            // send data to php
            const reply = await apiPost("api/create_group.php", {
                place_id: placeId,
                starts_at: startsAt,
                max_people: maxPeople,
                topic: topic,
                meeting_point: meetingPoint
            });

            // if fail to create a group
            if (!reply.body.ok) {
                alert(reply.body.error || "Failed to create a group");
                return;
            }

            // if successfully create a group
            alert("Group created successfully");

            // clear the form
            form.reset();

            holidayWarning.hidden = true;
            holidayWarning.textContent = "";
            checkVersion++;

            // tell GroupList to refresh
            document.dispatchEvent(new Event("groups:changed"));
        } catch (error) {
            console.error(error);
            alert("Unable to create group");
        } finally {
            submitButton.disabled = false;
        }
    });

    return form;
}