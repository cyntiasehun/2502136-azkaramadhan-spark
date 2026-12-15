</main>
</div>
</div>

<script>
    // Toggle Dropdown Notifikasi
    const btnNotif = document.getElementById('btnNotif');
    const menuNotif = document.getElementById('menuNotif');
    if (btnNotif && menuNotif) {
        btnNotif.addEventListener('click', (e) => {
            e.stopPropagation();
            menuNotif.classList.toggle('hidden');
        });
        document.addEventListener('click', () => menuNotif.classList.add('hidden'));
    }

    // Toggle Sidebar Mobile Drawer
    const btnSidebarMobile = document.getElementById('btnSidebarMobile');
    const closeSidebarMobile = document.getElementById('closeSidebarMobile');
    const appSidebar = document.getElementById('appSidebar');
    const sidebarBackdrop = document.getElementById('sidebarBackdrop');

    function openMobileSidebar() {
        if (!appSidebar || !sidebarBackdrop) return;
        appSidebar.classList.remove('-translate-x-full');
        sidebarBackdrop.classList.remove('hidden');
    }

    function closeMobileSidebar() {
        if (!appSidebar || !sidebarBackdrop) return;
        appSidebar.classList.add('-translate-x-full');
        sidebarBackdrop.classList.add('hidden');
    }

    if (btnSidebarMobile) btnSidebarMobile.addEventListener('click', openMobileSidebar);
    if (closeSidebarMobile) closeSidebarMobile.addEventListener('click', closeMobileSidebar);
    if (sidebarBackdrop) sidebarBackdrop.addEventListener('click', closeMobileSidebar);
</script>
</body>

</html>