<?php
// Read words and descriptions from CSV file
$words = [];
$descriptions = [];
if (($handle = fopen("data/words.csv", "r")) !== FALSE) {
    $header = fgetcsv($handle); // skip header
    while (($data = fgetcsv($handle)) !== FALSE) {
        $words[] = $data[0];
        $descriptions[$data[0]] = $data[1] ?? '';
    }
    fclose($handle);
}

// Get selected alphabet from query parameter
$selected = isset($_GET['letter']) ? strtoupper($_GET['letter']) : null;

// Get search query
$search_query = isset($_GET['search']) ? trim($_GET['search']) : '';

// Filter words by selected alphabet
$filtered_words = [];
if ($selected) {
    $seen = [];
    foreach ($words as $word) {
        if (strtoupper(substr($word, 0, 1)) === $selected) {
            if (!in_array($word, $seen)) {
                $filtered_words[] = $word;
                $seen[] = $word;
            }
        }
    }
    sort($filtered_words);
}

// Filter words by search query
$search_results = [];
if ($search_query !== '') {
    $seen_search = [];
    foreach ($words as $word) {
        if (stripos($word, $search_query) !== false) {
            if (!in_array($word, $seen_search)) {
                $search_results[] = $word;
                $seen_search[] = $word;
            }
        }
    }
    sort($search_results);
}

// Define descriptions for some words
$word_descriptions = [
    'APEL' => 'Apel adalah buah bulat yang bisa dimakan, dihasilkan dari pohon apel (Malus domestica), yang tumbuh di daerah beriklim sedang dan dingin. Buah ini memiliki berbagai varietas dengan warna kulit merah, hijau, atau kuning, daging buah yang keras, dan beberapa biji di bagian dalamnya. Apel populer di seluruh dunia karena rasanya yang lezat dan kandungan gizinya yang tinggi, seperti vitamin dan serat. Karakteristik Buah Apel: Bentuk dan Warna: Umumnya bulat, dengan ukuran diameter 5-10 cm, dan memiliki kulit berwarna merah, hijau, atau kuning tergantung varietasnya. Daging dan Biji: Daging buah apel umumnya keras dan memiliki beberapa biji di bagian tengahnya. Nutrisi: Kaya akan vitamin (A, B, C), mineral (kalsium, kalium, zat besi), dan serat, serta senyawa lain seperti pektin dan antioksidan yang bermanfaat bagi kesehatan. Asal-usul dan Budidaya: Asal: Apel pertama kali dibudidayakan di Asia Tengah dari spesies Malus sieversii. Penyebaran: Dari Asia Tengah, apel menyebar dan kini dibudidayakan di banyak daerah di dunia dengan suhu udara yang lebih dingin, termasuk di Indonesia di daerah dataran tinggi. Manfaat: Kesehatan: Apel bermanfaat untuk meningkatkan sistem kekebalan tubuh, mendukung pencernaan, mengontrol berat badan, dan dapat membantu menurunkan kolesterol.',
    // Add more word descriptions here as needed
];

// Generate alphabet links
$alphabet = range('A', 'Z');
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8" />
    <title>Ensiklopedia Bahasa Indonesia</title>
    <style>
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            padding: 20px;
            background: linear-gradient(135deg, #f5f7fa, #c3cfe2);
            color: #333;
        }
        h1 {
            text-align: center;
            color: #2c3e50;
            margin-bottom: 30px;
            font-weight: 700;
            font-size: 2.5em;
            text-shadow: 1px 1px 2px #bbb;
        }
        .alphabet {
            text-align: center;
            margin-bottom: 25px;
        }
        .alphabet a {
            margin: 0 8px;
            text-decoration: none;
            font-weight: 600;
            color: #2980b9;
            font-size: 1.2em;
            padding: 6px 12px;
            border-radius: 5px;
            transition: background-color 0.3s ease, color 0.3s ease;
            box-shadow: 0 2px 5px rgba(0,0,0,0.1);
        }
        .alphabet a:hover {
            background-color: #2980b9;
            color: #fff;
        }
        .alphabet a.selected {
            background-color: #e74c3c;
            color: #fff;
            box-shadow: 0 4px 10px rgba(231, 76, 60, 0.6);
        }
        ul.words {
            list-style-type: none;
            padding-left: 0;
            max-width: 900px;
            margin: 0 auto;
            background: #fff;
            border-radius: 10px;
            box-shadow: 0 8px 20px rgba(0,0,0,0.1);
            padding: 20px 30px;
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 15px;
        }
        ul.words li {
            padding: 12px;
            background-color: #f9f9f9;
            border-radius: 5px;
            font-size: 1.1em;
            transition: background-color 0.2s ease;
            border: 1px solid #eee;
        }
        ul.words li:hover {
            background-color: #f0f8ff;
        }
        ul.words li a {
            color: #2980b9;
            text-decoration: none;
            font-weight: 700;
            cursor: pointer;
        }
        ul.words li a:hover {
            text-decoration: underline;
        }
        /* Modal styles */
        .modal {
            display: none;
            position: fixed;
            z-index: 1000;
            left: 0;
            top: 0;
            width: 100%;
            height: 100%;
            overflow: auto;
            background-color: rgba(0,0,0,0.5);
        }
        .modal-content {
            background-color: #fff;
            margin: 15% auto;
            padding: 20px;
            border: 1px solid #888;
            width: 80%;
            max-width: 600px;
            border-radius: 10px;
            box-shadow: 0 8px 20px rgba(0,0,0,0.3);
        }
        .close {
            color: #aaa;
            float: right;
            font-size: 28px;
            font-weight: bold;
            cursor: pointer;
        }
        .close:hover,
        .close:focus {
            color: #000;
            text-decoration: none;
        }
        .modal h2 {
            margin-top: 0;
            color: #2c3e50;
        }
        .modal p {
            line-height: 1.6;
            color: #555;
        }
        /* Floating back to top button */
        #backToTop {
            display: none;
            position: fixed;
            bottom: 20px;
            right: 20px;
            z-index: 99;
            font-size: 18px;
            border: none;
            outline: none;
            background-color: #2980b9;
            color: white;
            cursor: pointer;
            padding: 15px;
            border-radius: 50%;
            box-shadow: 0 4px 10px rgba(0,0,0,0.3);
            transition: background-color 0.3s ease;
        }
        #backToTop:hover {
            background-color: #3498db;
        }
    </style>
</head>
<body>
    <h1>Ensiklopedia Bahasa Indonesia</h1>
    <div class="alphabet">
        <?php
        $rows = 2;
        $cols = 13;
        $letters = $alphabet;
        $total = count($letters);
        echo '<table style="margin: 0 auto; border-collapse: separate; border-spacing: 10px 10px;">';
        for ($r = 0; $r < $rows; $r++) {
            echo '<tr>';
            for ($c = 0; $c < $cols; $c++) {
                $index = $r * $cols + $c;
                if ($index < $total) {
                    $letter = $letters[$index];
                    $class = ($selected === $letter) ? 'selected' : '';
                    echo '<td style="padding: 0;">';
                    echo '<a href="?letter=' . $letter . '" class="' . $class . '" style="display: inline-block; padding: 6px 12px; font-weight: 600; color: #2980b9; font-size: 1.2em; border-radius: 5px; text-decoration: none; box-shadow: 0 2px 5px rgba(0,0,0,0.1); transition: background-color 0.3s ease, color 0.3s ease;">' . $letter . '</a>';
                    echo '</td>';
                } else {
                    echo '<td></td>';
                }
            }
            echo '</tr>';
        }
        echo '</table>';
        ?>
    </div>

    <div class="search-container" style="text-align:center; margin-bottom:20px;">
        <form method="GET" action="">
            <input type="text" name="search" placeholder="Cari kata..." value="<?= isset($_GET['search']) ? htmlspecialchars($_GET['search']) : '' ?>" style="width: 300px; padding: 8px 12px; font-size: 1em; border: 1px solid #ccc; border-radius: 5px; box-shadow: inset 0 1px 3px rgba(0,0,0,0.1); transition: border-color 0.3s ease;" />
            <button type="submit" style="padding: 8px 16px; font-size: 1em; background-color: #2980b9; color: #fff; border: none; border-radius: 5px; margin-left: 8px; cursor: pointer; box-shadow: 0 2px 5px rgba(0,0,0,0.1); transition: background-color 0.3s ease;">Cari</button>
        </form>
    </div>

    <div class="random-container" style="text-align:center; margin-bottom:30px;">
        <button onclick="showRandomWord()" style="background-color: #27ae60; color: white; border: none; padding: 12px 24px; font-size: 1.2em; border-radius: 8px; cursor: pointer; box-shadow: 0 4px 10px rgba(39, 174, 96, 0.4); transition: background-color 0.3s ease;">🎲 Acak Kata</button>
    </div>

    <?php if ($search_query !== ''): ?>
        <h2>Hasil pencarian untuk "<?= htmlspecialchars($search_query) ?>"</h2>
        <?php if (count($search_results) > 0): ?>
            <ul class="words">
                <?php foreach ($search_results as $word): ?>
                    <li>
                        <strong><a onclick="showModal('<?= htmlspecialchars($word) ?>', '<?= htmlspecialchars($descriptions[$word]) ?>')"><?= htmlspecialchars($word) ?></a></strong>
                    </li>
                <?php endforeach; ?>
            </ul>
        <?php else: ?>
            <p>Tidak ada kata yang cocok dengan pencarian.</p>
        <?php endif; ?>
    <?php elseif ($selected): ?>
        <?php if (count($filtered_words) > 0): ?>
            <ul class="words">
                <?php foreach ($filtered_words as $word): ?>
                    <li>
                        <strong><a onclick="showModal('<?= htmlspecialchars($word) ?>', '<?= htmlspecialchars($descriptions[$word]) ?>')"><?= htmlspecialchars($word) ?></a></strong>
                    </li>
                <?php endforeach; ?>
            </ul>
        <?php else: ?>
            <p>Tidak ada kata dengan huruf "<?= $selected ?>"</p>
        <?php endif; ?>
    <?php else: ?>
        <p>Silakan pilih huruf alfabet di atas untuk melihat kata-kata.</p>
    <?php endif; ?>

    <!-- Modal -->
    <div id="wordModal" class="modal">
        <div class="modal-content">
            <span class="close" onclick="closeModal()">&times;</span>
            <h2 id="modalTitle"></h2>
            <p id="modalDescription"></p>
        </div>
    </div>

    <!-- Back to Top Button -->
    <button id="backToTop" title="Kembali ke atas">↑</button>

    <script>
        const words = <?= json_encode($words) ?>;
        const descriptions = <?= json_encode($descriptions) ?>;

        function showModal(word, description) {
            document.getElementById('modalTitle').innerText = word;
            document.getElementById('modalDescription').innerText = description;
            document.getElementById('wordModal').style.display = 'block';
        }

        function closeModal() {
            document.getElementById('wordModal').style.display = 'none';
        }

        function showRandomWord() {
            if (words.length === 0) return;
            const randomIndex = Math.floor(Math.random() * words.length);
            const word = words[randomIndex];
            const description = descriptions[word] || 'Deskripsi tidak tersedia.';
            showModal(word, description);
        }

        // Close modal when clicking outside
        window.onclick = function(event) {
            var modal = document.getElementById('wordModal');
            if (event.target == modal) {
                modal.style.display = 'none';
            }
        }
    </script>
</body>
</html>
