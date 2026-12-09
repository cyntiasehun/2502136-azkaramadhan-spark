</main>
    </div>
</div>

<script>
    const btnNotif = document.getElementById('btnNotif');
    const menuNotif = document.getElementById('menuNotif');
    if (btnNotif && menuNotif) {
        btnNotif.addEventListener('click', (e) => {
            e.stopPropagation();
            menuNotif.classList.toggle('hidden');
        });
        document.addEventListener('click', () => menuNotif.classList.add('hidden'));
    }
</script>
</body>
</html>