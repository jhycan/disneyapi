<?php
// Secure API request
$api_url = "https://api.disneyapi.dev/character";
$response = @file_get_contents($api_url);
if ($response === false) {
    die("Failed to fetch data from Disney API.");
}
$data = json_decode($response, true);
$characters = $data['data'] ?? [];

function e($str) {
    return htmlspecialchars($str, ENT_QUOTES, 'UTF-8');
}
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <title>Disney Characters</title>
    <link rel="stylesheet" href="css/style.css">

    <style>
        /* ✅ Search Container */
/* 🔍 Search Box */
.search-box {
    width: 100%;
    max-width: 420px;
    margin: 30px auto;
    display: flex;
    justify-content: center;
}

/* ✅ Search Input Style */
.search-box input {
    width: 100%;
    padding: 14px 18px;
    border: 1.8px solid #c9d6e8;
    border-radius: 12px;
    font-size: 1rem;
    background: #f5f8ff;
    transition: all 0.25s ease;
    font-family: "Poppins", sans-serif;
}

/* ✅ Search Hover + Focus Effects */
.search-box input:hover {
    background-color: #fff;
}

.search-box input:focus {
    border-color: #007bff;
    box-shadow: 0 0 10px rgba(0, 123, 255, .35);
    background: #ffffff;
    outline: none;
}

/* ✅ Cards Container (Fix for alignment issue) */
.cards-container {
    display: flex;
    flex-wrap: wrap;
    justify-content: center;  /* Center cards horizontally */
    align-items: flex-start;   /* Keep cards at the top, not bottom */
    gap: 20px;
    margin-top: 30px;
}

/* ✅ Individual Card */
.card {
    transition: all 0.25s ease-in-out;
}

/* ✅ Animation when hiding filtered cards */
.card.hide {
    opacity: 0;
    transform: translateY(10px) scale(0.95);
    pointer-events: none;
}

/* ✅ No results message */
.no-results {
    text-align: center;
    font-size: 1.1rem;
    color: #555;
    margin-top: 20px;
    display: none;
}


    </style>
</head>

<body>
<header>
    <h1 class="header-tag">Disney Character Gallery</h1>
    <p>Discover your favorite Disney characters and read their stories!</p>

    <!-- Logout -->
    <form action="logout.php" method="POST" style="display:inline;">
        <button type="submit" class="logout-btn">Logout</button>
    </form>
</header>

<!-- ✅ Search Input -->
<div class="search-box">
    <input type="text" id="searchInput" placeholder="Search character...">
</div>

<div class="container" id="characterContainer">
    <?php foreach ($characters as $char): ?>
        <div class="card" data-name="<?= strtolower(e($char['name'])) ?>">
            <div class="image-box">
                <img src="<?= e($char['imageUrl']) ?>" alt="<?= e($char['name']) ?>">
            </div>
            <h3><?= e($char['name']) ?></h3>
            <form action="story.php" method="GET">
                <input type="hidden" name="id" value="<?= e($char['_id']) ?>">
                <button type="submit">Read Story</button>
            </form>
        </div>
    <?php endforeach; ?>
</div>

<footer>
    <p>© <?= date('Y') ?> Jhyzie S. Cano | All Rights Reserved.</p>
</footer>

<script>
const input = document.getElementById("searchInput");
const cards = Array.from(document.querySelectorAll(".card"));
const container = document.querySelector(".container");

// highlight function
function highlight(text, term) {
    if (!term) return text;
    const regex = new RegExp(`(${term})`, "gi");
    return text.replace(regex, `<span style="color:#00eaff;font-weight:700;">$1</span>`);
}

input.addEventListener("keyup", () => {
    let term = input.value.toLowerCase().trim();
    let matched = [];

    cards.forEach(card => {
        let name = card.getAttribute("data-name").toLowerCase();
        const titleEl = card.querySelector("h3");

        if (name.includes(term)) {
            card.classList.remove("hide");

            // highlight matched name
            titleEl.innerHTML = highlight(titleEl.textContent, term);

            matched.push(card);
        } else {
            card.classList.add("hide");
            titleEl.textContent = titleEl.textContent;
        }
    });

    // reorder cards (bring matches to top)
    matched.forEach(card => container.prepend(card));

    // ✅ scroll inside container only, NOT the whole page
    if (matched.length > 0) {
        container.scrollTo({
            top: matched[0].offsetTop - 80,
            behavior: "smooth"
        });
    }
});
</script>



</body>
</html>
