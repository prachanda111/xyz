// ===== AJAX: live autocomplete on the "Movie name" box =====
// As you type, it asks ajax_search.php for matching movies (no page reload).
const box  = document.getElementById("q");
const list = document.getElementById("suggestions");
let items = [];
let active = -1;
let timer;

function closeList() {
    list.hidden = true;
    list.replaceChildren();
    active = -1;
}

function choose(item) {
    box.value = item.movie_name;
    closeList();
    box.form.submit();
}

function highlight(i) {
    list.querySelectorAll("li").forEach((li, n) => li.classList.toggle("active", n === i));
    active = i;
}

box.addEventListener("input", () => {
    clearTimeout(timer);
    timer = setTimeout(async () => {          // wait until the user stops typing for 0.2s
        const term = box.value.trim();
        if (term === "") { closeList(); return; }

        try {
            const res = await fetch("ajax_search.php?term=" + encodeURIComponent(term));
            items = await res.json();
        } catch (err) {
            closeList();
            return;
        }

        list.replaceChildren();
        if (items.length === 0) {
            const li = document.createElement("li");
            li.className = "none";
            li.textContent = "No matching movies";
            list.appendChild(li);
        }
        items.forEach((item, i) => {
            // textContent (never innerHTML), so data can't run as code (XSS-safe)
            const li = document.createElement("li");
            const name = document.createElement("span");
            name.textContent = item.movie_name;
            const meta = document.createElement("small");
            meta.textContent = item.genre + " · " + item.year;
            li.append(name, meta);
            li.addEventListener("mousedown", (e) => { e.preventDefault(); choose(item); });
            li.addEventListener("mouseenter", () => highlight(i));
            list.appendChild(li);
        });
        active = -1;
        list.hidden = false;
    }, 200);
});

// Keyboard: arrow keys to move, Enter to pick, Esc to close
box.addEventListener("keydown", (e) => {
    if (list.hidden || items.length === 0) return;
    if (e.key === "ArrowDown") { e.preventDefault(); highlight((active + 1) % items.length); }
    if (e.key === "ArrowUp")   { e.preventDefault(); highlight((active - 1 + items.length) % items.length); }
    if (e.key === "Enter" && active >= 0) { e.preventDefault(); choose(items[active]); }
    if (e.key === "Escape") closeList();
});
box.addEventListener("blur", closeList);
