<?php
// Mendeteksi nama file halaman yang sedang aktif saat ini
$current_page = basename($_SERVER['PHP_SELF']);
?>
<style>
    /* ================= GLOBAL NAVBAR CSS ================= */
    .main-navbar {
        background: linear-gradient(135deg, var(--primary), #3b82f6);
        padding: 1rem 2rem;
        display: flex;
        justify-content: space-between;
        align-items: center;
        color: white;
        box-shadow: 0 4px 6px -1px rgba(0,0,0,0.1);
        position: sticky;
        top: 0;
        z-index: 100;
    }
    .nav-brand {
        font-size: 1.5rem;
        font-weight: 800;
        letter-spacing: -0.5px;
        display: flex;
        align-items: center;
        gap: 0.5rem;
    }
    .nav-links {
        display: flex;
        gap: 1rem;
    }
    .nav-item {
        color: white;
        text-decoration: none;
        font-weight: 600;
        padding: 0.5rem 1rem;
        border-radius: 6px;
        background: rgba(255, 255, 255, 0.1);
        transition: all 0.2s ease-in-out;
        display: flex;
        align-items: center;
        gap: 0.5rem;
    }
    .nav-item:hover {
        background: rgba(255, 255, 255, 0.25);
        transform: translateY(-2px);
    }
    .nav-item.active {
        background: white;
        color: var(--primary);
        box-shadow: 0 2px 4px rgba(0,0,0,0.1);
    }
</style>

<nav class="main-navbar">
    <div class="nav-brand">
        📚 ArXiv Pro
    </div>
    <div class="nav-links">
        <a href="index.php" class="nav-item <?php echo ($current_page == 'index.php') ? 'active' : ''; ?>">
            ⬇️ Downloader
        </a>
        <a href="explorer.php" class="nav-item <?php echo ($current_page == 'explorer.php') ? 'active' : ''; ?>">
            🗂️ File Explorer
        </a>
    </div>
</nav>