<?php
/**
 * Users Management - Table View
 * Minimalist White Design, Zero Emojis, Zero Neon
 */
declare(strict_types=1);
$pageTitle = 'Users Management';
require __DIR__ . '/../layout/header.php';
?>

<div class="min-h-screen flex bg-white">
    <!-- Left Navigation Sidebar -->
    <?php require __DIR__ . '/../layout/sidebar.php'; ?>

    <!-- Main Workspace -->
    <div class="flex-1 flex flex-col min-w-0 bg-[#fcfcfc]">
        <!-- Top App Bar -->
        <header class="h-16 border-b border-slate-200 bg-white px-4 sm:px-6 lg:px-8 flex items-center justify-between sticky top-0 z-30">
            <div class="flex items-center gap-2 sm:gap-3">
                <!-- Responsive Sidebar Toggle Button -->
                <button type="button" 
                        onclick="toggleSidebar()" 
                        class="p-2 -ml-1.5 rounded-lg text-slate-600 hover:text-slate-900 hover:bg-slate-100 focus:outline-none transition-colors"
                        title="Toggle Navigation"
                        aria-label="Toggle Navigation">
                    <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke-width="1.75" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M3.75 6.75h16.5M3.75 12h16.5m-16.5 5.25h16.5" />
                    </svg>
                </button>

                <a href="/admin/dashboard" class="text-xs text-slate-600 hover:text-slate-900 transition-colors hidden sm:inline">Dashboard</a>
                <span class="text-slate-300 hidden sm:inline">/</span>
                <h1 class="text-sm sm:text-base font-semibold text-slate-900 tracking-tight">Users</h1>
                <span class="text-slate-300">/</span>
                <span class="text-xs text-slate-600 font-normal">Merchant Directory</span>
            </div>

            <div class="flex items-center gap-3">
                <a href="/admin/users/create" class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-md bg-slate-900 hover:bg-slate-800 text-white text-xs font-medium transition-colors shadow-sm">
                    <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15" />
                    </svg>
                    <span>Add User</span>
                </a>
            </div>
        </header>

        <!-- Main Content Area -->
        <main class="app-main app-main--list space-y-6">

            <!-- Success Notification -->
            <?php if (!empty($success)): ?>
                <div class="p-4 rounded-lg bg-emerald-50 border border-emerald-200 text-emerald-900 text-xs flex items-center justify-between">
                    <div class="flex items-center gap-2.5">
                        <svg class="w-4 h-4 text-emerald-600 shrink-0" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" d="m4.5 12.75 6 6 9-13.5" />
                        </svg>
                        <span><?= e($success) ?></span>
                    </div>
                    <button type="button" onclick="this.parentElement.remove()" class="text-emerald-700 hover:text-emerald-950">
                        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M6 18 18 6M6 6l12 12" />
                        </svg>
                    </button>
                </div>
            <?php endif; ?>

            <!-- Error Notification -->
            <?php if (!empty($error)): ?>
                <div class="p-4 rounded-lg bg-rose-50 border border-rose-200 text-rose-900 text-xs flex items-center justify-between">
                    <div class="flex items-center gap-2.5">
                        <svg class="w-4 h-4 text-rose-600 shrink-0" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m9-.75a9 9 0 1 1-18 0 9 9 0 0 1 18 0Zm-9 3.75h.008v.008H12v-.008Z" />
                        </svg>
                        <span><?= e($error) ?></span>
                    </div>
                    <button type="button" onclick="this.parentElement.remove()" class="text-rose-700 hover:text-rose-950">
                        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M6 18 18 6M6 6l12 12" />
                        </svg>
                    </button>
                </div>
            <?php endif; ?>

            <!-- Search and Filter Toolbar -->
            <div class="bg-white rounded-xl border border-slate-200 p-4 shadow-sm">
                <form action="/admin/users" method="GET" class="flex flex-col sm:flex-row gap-3 items-center justify-between">
                    <div class="relative w-full sm:w-80">
                        <div class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3 text-slate-400">
                            <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="1.75" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" d="m21 21-5.197-5.197m0 0A7.5 7.5 0 1 0 5.196 5.196a7.5 7.5 0 0 0 10.607 10.607Z" />
                            </svg>
                        </div>
                        <input type="text" 
                               name="search" 
                               value="<?= e($search) ?>" 
                               placeholder="Search name, email, WhatsApp, or key..." 
                               class="block w-full rounded-lg border border-slate-300 bg-white pl-9 pr-3 py-2 text-xs text-slate-900 placeholder:text-slate-400 focus:border-slate-900 focus:outline-none focus:ring-1 focus:ring-slate-900 transition-colors">
                    </div>

                    <div class="flex items-center gap-2.5 w-full sm:w-auto justify-end">
                        <select name="status" 
                                onchange="this.form.submit()"
                                class="rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs text-slate-700 focus:border-slate-900 focus:outline-none focus:ring-1 focus:ring-slate-900 transition-colors">
                            <option value="" <?= $status === '' ? 'selected' : '' ?>>All Statuses</option>
                            <option value="approved" <?= $status === 'approved' ? 'selected' : '' ?>>Approved</option>
                            <option value="suspended" <?= $status === 'suspended' ? 'selected' : '' ?>>Suspended</option>
                        </select>

                        <button type="submit" class="px-3 py-2 rounded-lg bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-medium transition-colors">
                            Filter
                        </button>
                        
                        <?php if ($search !== '' || $status !== ''): ?>
                            <a href="/admin/users" class="px-3 py-2 rounded-lg text-slate-500 hover:text-slate-800 text-xs transition-colors">
                                Reset
                            </a>
                        <?php endif; ?>
                    </div>
                </form>
            </div>

            <!-- Beautiful Minimalist Table -->
            <div class="bg-white rounded-xl border border-slate-200 shadow-sm overflow-hidden">
                <div class="overflow-x-auto">
                    <table class="w-full text-left border-collapse text-xs">
                        <thead>
                            <tr class="border-b border-slate-200 bg-slate-50/70 text-[11px] font-semibold uppercase tracking-wider text-slate-600">
                                <th scope="col" class="py-3 px-4 sm:px-6">User / Merchant</th>
                                <th scope="col" class="py-3 px-4">WhatsApp</th>
                                <th scope="col" class="py-3 px-4">Public Key</th>
                                <th scope="col" class="py-3 px-4">Withdrawal Bank</th>
                                <th scope="col" class="py-3 px-4">Status</th>
                                <th scope="col" class="py-3 px-4 text-right">Actions</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            <?php if (empty($users)): ?>
                                <tr>
                                    <td colspan="6" class="py-12 text-center text-slate-500">
                                        <div class="max-w-xs mx-auto space-y-3">
                                            <div class="w-10 h-10 rounded-lg bg-slate-100 text-slate-400 mx-auto flex items-center justify-center">
                                                <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke-width="1.75" stroke="currentColor">
                                                    <path stroke-linecap="round" stroke-linejoin="round" d="M15.75 6a3.75 3.75 0 1 1-7.5 0 3.75 3.75 0 0 1 7.5 0ZM4.501 20.118a7.5 7.5 0 0 1 14.998 0A17.933 17.933 0 0 1 12 21.75c-2.676 0-5.216-.584-7.499-1.632Z" />
                                                </svg>
                                            </div>
                                            <p class="font-medium text-slate-800 text-xs">No users found</p>
                                            <p class="text-[11px] text-slate-500">Get started by creating your first merchant user account.</p>
                                            <a href="/admin/users/create" class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-md bg-slate-900 text-white text-xs font-medium hover:bg-slate-800 transition-colors">
                                                <span>Add First User</span>
                                            </a>
                                        </div>
                                    </td>
                                </tr>
                            <?php else: ?>
                                <?php foreach ($users as $u): ?>
                                    <tr class="hover:bg-slate-50/50 transition-colors">
                                        <!-- User Name & Email -->
                                        <td class="py-3.5 px-4 sm:px-6">
                                            <div class="flex items-center gap-3">
                                                <div class="w-8 h-8 rounded-full bg-slate-100 text-slate-700 border border-slate-200 flex items-center justify-center font-medium text-xs shrink-0">
                                                    <?= strtoupper(substr($u['name'] ?? 'U', 0, 1)) ?>
                                                </div>
                                                <div class="min-w-0">
                                                    <a href="/admin/users/view?id=<?= (int)$u['id'] ?>" class="font-semibold text-slate-900 hover:underline truncate block">
                                                        <?= e($u['name']) ?>
                                                    </a>
                                                    <span class="text-[11px] text-slate-500 truncate block">
                                                        <?= e($u['email']) ?>
                                                    </span>
                                                </div>
                                            </div>
                                        </td>

                                        <!-- WhatsApp -->
                                        <td class="py-3.5 px-4 text-slate-700 whitespace-nowrap">
                                            <?= !empty($u['whatsapp']) ? e($u['whatsapp']) : '<span class="text-slate-400">—</span>' ?>
                                        </td>

                                        <!-- Public Key -->
                                        <td class="py-3.5 px-4 whitespace-nowrap">
                                            <div class="flex items-center gap-1.5 font-mono text-[11px] text-slate-600 bg-slate-100 px-2 py-0.5 rounded border border-slate-200 inline-flex max-w-[200px]">
                                                <span class="truncate"><?= e($u['public_key']) ?></span>
                                                <button type="button" 
                                                        onclick="copyText('<?= e($u['public_key']) ?>', this)" 
                                                        title="Copy public key" 
                                                        class="text-slate-400 hover:text-slate-700 shrink-0">
                                                    <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke-width="1.75" stroke="currentColor">
                                                        <path stroke-linecap="round" stroke-linejoin="round" d="M15.75 17.25v3.375c0 .621-.504 1.125-1.125 1.125h-9.75a1.125 1.125 0 0 1-1.125-1.125V7.875c0-.621.504-1.125 1.125-1.125H6.75a9.06 9.06 0 0 1 1.5.124m7.5 10.376h3.375c.621 0 1.125-.504 1.125-1.125V11.25c0-4.46-3.243-8.161-7.5-8.876a9.06 9.06 0 0 0-1.5-.124H9.375c-.621 0-1.125.504-1.125 1.125v3.5m7.5 10.375H9.375a1.125 1.125 0 0 1-1.125-1.125v-9.25m12 6.625v-1.875a3.375 3.375 0 0 0-3.375-3.375h-1.5a1.125 1.125 0 0 1-1.125-1.125v-1.5a3.375 3.375 0 0 0-3.375-3.375H9.75" />
                                                    </svg>
                                                </button>
                                            </div>
                                        </td>

                                        <!-- Bank Details -->
                                        <td class="py-3.5 px-4 text-slate-700 whitespace-nowrap">
                                            <?php if (!empty($u['bank_name'])): ?>
                                                <div class="leading-tight">
                                                    <p class="font-medium text-slate-900"><?= e($u['bank_name']) ?></p>
                                                    <p class="text-[10px] text-slate-500"><?= e($u['account_title'] ?? '') ?> - <?= e($u['account_number'] ?? '') ?></p>
                                                </div>
                                            <?php else: ?>
                                                <span class="text-slate-400">—</span>
                                            <?php endif; ?>
                                        </td>

                                        <!-- Status Badge -->
                                        <td class="py-3.5 px-4 whitespace-nowrap">
                                            <?php if ($u['status'] === 'approved'): ?>
                                                <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded text-[10px] font-medium bg-emerald-50 text-emerald-700 border border-emerald-200">
                                                    <span class="w-1.5 h-1.5 rounded-full bg-emerald-600"></span>
                                                    Approved
                                                </span>
                                            <?php else: ?>
                                                <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded text-[10px] font-medium bg-rose-50 text-rose-700 border border-rose-200">
                                                    <span class="w-1.5 h-1.5 rounded-full bg-rose-600"></span>
                                                    Suspended
                                                </span>
                                            <?php endif; ?>
                                        </td>

                                        <!-- Action Buttons -->
                                        <td class="py-3.5 px-4 sm:px-6 text-right whitespace-nowrap">
                                            <div class="flex items-center justify-end gap-1.5">
                                                <!-- View -->
                                                <a href="/admin/users/view?id=<?= (int)$u['id'] ?>" 
                                                   title="View Details"
                                                   class="p-1.5 rounded text-slate-500 hover:text-slate-900 hover:bg-slate-100 transition-colors">
                                                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke-width="1.75" stroke="currentColor">
                                                        <path stroke-linecap="round" stroke-linejoin="round" d="M2.036 12.322a1.012 1.012 0 0 1 0-.639C3.423 7.51 7.36 4.5 12 4.5c4.638 0 8.573 3.007 9.963 7.178.07.207.07.431 0 .639C20.577 16.49 16.64 19.5 12 19.5c-4.638 0-8.573-3.007-9.963-7.178Z" />
                                                        <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 1 1-6 0 3 3 0 0 1 6 0Z" />
                                                    </svg>
                                                </a>

                                                <!-- Edit -->
                                                <a href="/admin/users/edit?id=<?= (int)$u['id'] ?>" 
                                                   title="Edit User"
                                                   class="p-1.5 rounded text-slate-500 hover:text-slate-900 hover:bg-slate-100 transition-colors">
                                                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke-width="1.75" stroke="currentColor">
                                                        <path stroke-linecap="round" stroke-linejoin="round" d="m16.862 4.487 1.687-1.688a1.875 1.875 0 1 1 2.652 2.652L10.582 16.07a4.5 4.5 0 0 1-1.897 1.13L6 18l.8-2.685a4.5 4.5 0 0 1 1.13-1.897l8.932-8.931Zm0 0L19.5 7.125M18 14v4.75A2.25 2.25 0 0 1 15.75 21H5.25A2.25 2.25 0 0 1 3 18.75V8.25A2.25 2.25 0 0 1 5.25 6H10" />
                                                    </svg>
                                                </a>

                                                <!-- Delete -->
                                                <form action="/admin/users/delete" method="POST" class="inline"
                                                      data-confirm="<?= e('Permanently delete user "' . $u['name'] . '"? This cannot be undone.') ?>"
                                                      data-confirm-title="Delete user"
                                                      data-confirm-ok="Delete"
                                                      data-confirm-variant="danger">
                                                    <input type="hidden" name="csrf_token" value="<?= csrf_token() ?>">
                                                    <input type="hidden" name="id" value="<?= (int)$u['id'] ?>">
                                                    <button type="submit" 
                                                            title="Delete User"
                                                            class="p-1.5 rounded text-rose-500 hover:text-rose-700 hover:bg-rose-50 transition-colors">
                                                        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke-width="1.75" stroke="currentColor">
                                                            <path stroke-linecap="round" stroke-linejoin="round" d="m14.74 9-.346 9m-4.788 0L9.26 9m9.968-3.21c.342.052.682.107 1.022.166m-1.022-.165L18.16 19.673a2.25 2.25 0 0 1-2.244 2.077H8.084a2.25 2.25 0 0 1-2.244-2.077L4.772 5.79m14.456 0a48.108 48.108 0 0 0-3.478-.397m-12 .562c.34-.059.68-.114 1.022-.165m0 0a48.11 48.11 0 0 1 3.478-.397m7.5 0v-.916c0-1.18-.91-2.164-2.09-2.201a51.964 51.964 0 0 0-3.32 0c-1.18.037-2.09 1.022-2.09 2.201v.916m7.5 0a48.667 48.667 0 0 0-7.5 0" />
                                                        </svg>
                                                    </button>
                                                </form>
                                            </div>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>

        </main>
    </div>
</div>

<script>
    function copyText(text, btn) {
        navigator.clipboard.writeText(text).then(() => {
            const original = btn.innerHTML;
            btn.innerHTML = '<svg class="w-3.5 h-3.5 text-emerald-600" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="m4.5 12.75 6 6 9-13.5" /></svg>';
            setTimeout(() => {
                btn.innerHTML = original;
            }, 1500);
        });
    }
</script>

<?php require __DIR__ . '/../layout/footer.php'; ?>
