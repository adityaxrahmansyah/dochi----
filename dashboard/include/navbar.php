<nav class="dashboard-header">
        <div class="w-full px-4 sm:px-6 lg:px-8">
            <div class="flex justify-between h-16">
                <div class="flex items-center">
                    <button id="mobile-menu-btn" class="mobile-menu-btn md:hidden mr-4">
                        <i class="bi bi-list"></i>
                    </button>
                    <a href="/" class="brand-logo text-xl font-bold">Dochi.co</a>
                </div>
                <div class="flex items-center space-x-4">
                    <span class="text-sm text-gray-300">Welcome, <?= htmlspecialchars($user['username']) ?></span>
                    <div class="user-avatar">
                        <?= strtoupper(substr($user['username'], 0, 1)) ?>
                    </div>
                </div>
            </div>
        </div>
    </nav>