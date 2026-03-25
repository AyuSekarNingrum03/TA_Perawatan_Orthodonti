<?php
date_default_timezone_set('Asia/Jakarta');
// FILE: komponen_kalender.php

// --- (BAGIAN 1: CSS UNTUK TAMPILAN) ---
?>
<style>
.calendar-table { table-layout: fixed; }
.calendar-table th, .calendar-table td {
  text-align: center; padding: 0.5rem 0.25rem; vertical-align: middle;
  height: 45px; border: 1px solid #dee2e6;
}
.calendar-table .day-header { font-weight: 600; font-size: 0.9rem; color: #6c757d; height: auto; }
.calendar-table .other-month { color: #adb5bd; background-color: #f8f9fa; }

/* Link Tanggal */
.day-link {
  display: flex; justify-content: center; align-items: center;
  text-decoration: none; font-size: 0.95rem;
  width: 40px; height: 40px; margin: auto;
  border-radius: 50%; color: #212529; transition: all 0.2s ease-in-out;
}
.day-link:hover { background-color: #e9ecef; color: #000; }

/* Highlight Hari Ini & Selected */
.day-link.today { background-color: #0d6efd; color: #fff; font-weight: 600; }
.day-link.selected { border: 2px solid #0d6efd; background-color: #e7f0ff; color: #0b5ed7; font-weight: 600; }
.day-link.today.selected { box-shadow: 0 0 0 3px rgba(13,110,253,0.5); }
</style>

<?php
// --- (BAGIAN 2: LOGIKA PHP KALENDER) ---

// [PERBAIKAN UTAMA] Deteksi nama file halaman saat ini secara otomatis
// Jadi kalau dibuka di 'reservasi.php' dia link ke sana, kalau di 'behel.php' link ke situ.
$current_page = basename($_SERVER['PHP_SELF']); 

$today_date = date('Y-m-d');
$today_day = date('j');

$month = $_GET['month'] ?? date('m');
$year = $_GET['year'] ?? date('Y');
$selected_date = $_GET['date'] ?? null;

$first_day_timestamp = mktime(0, 0, 0, $month, 1, $year);
$month_name = date('F Y', $first_day_timestamp);
$total_days_in_month = date('t', $first_day_timestamp);
$first_day_of_week = date('w', $first_day_timestamp);

// Link Navigasi Bulan (Relative link, aman)
$prev_month = date('m', mktime(0, 0, 0, $month - 1, 1, $year));
$prev_year = date('Y', mktime(0, 0, 0, $month - 1, 1, $year));
$prev_link = "?month=$prev_month&year=$prev_year"; // Tetap di halaman yg sama

$next_month = date('m', mktime(0, 0, 0, $month + 1, 1, $year));
$next_year = date('Y', mktime(0, 0, 0, $month + 1, 1, $year));
$next_link = "?month=$next_month&year=$next_year"; // Tetap di halaman yg sama

// --- (BAGIAN 3: TAMPILAN HTML) ---
?>
<div class="card mb-3"> <div class="card-body">
    <div class="d-flex justify-content-between align-items-center mb-2">
      <a href="<?php echo $prev_link; ?>" class="btn btn-light-secondary btn-sm"><i class="ti ti-chevron-left"></i></a>
      <h5 class="mb-0"><?php echo strtoupper($month_name); ?></h5>
      <a href="<?php echo $next_link; ?>" class="btn btn-light-secondary btn-sm"><i class="ti ti-chevron-right"></i></a>
    </div>
    
    <table class="table table-bordered calendar-table mb-0">
      <thead class="table-light">
        <tr>
          <th class="day-header text-danger">S</th> <th class="day-header">M</th>
          <th class="day-header">T</th>
          <th class="day-header">W</th>
          <th class="day-header">T</th>
          <th class="day-header">F</th>
          <th class="day-header">S</th>
        </tr>
      </thead>
      <tbody>
        <tr>
          <?php
          for ($i = 0; $i < $first_day_of_week; $i++) { echo '<td class="other-month"></td>'; }

          $current_day = 1;
          while ($current_day <= $total_days_in_month) {
            if (date('w', mktime(0, 0, 0, $month, $current_day, $year)) == 0 && $current_day != 1) {
              echo '</tr><tr>';
            }

            $current_date_full = "$year-$month-" . str_pad($current_day, 2, '0', STR_PAD_LEFT);
            
            // [PERBAIKAN LINK] Menggunakan variabel $current_page
            $link_filter_tanggal = "$current_page?filter=tanggal&date=$current_date_full&month=$month&year=$year";
            
            $css_class = 'day-link';
            if ($current_date_full == $today_date) $css_class .= ' today';
            else if ($current_date_full == $selected_date) $css_class .= ' selected';

            echo '<td>';
            echo "<a href='$link_filter_tanggal' class='$css_class'>$current_day</a>";
            echo '</td>';

            $current_day++;
          }

          $remaining_cells = 7 - (date('w', mktime(0, 0, 0, $month, $total_days_in_month, $year)) + 1);
          if ($remaining_cells < 7) {
            for ($i = 0; $i < $remaining_cells; $i++) { echo '<td class="other-month"></td>'; }
          }
          ?>
        </tr>
      </tbody>
    </table>
  </div>
</div>