/* ============================================================
   CLEAN&FAIRCOS - ADMIN.JS (admin panel)
   ============================================================ */

document.addEventListener('DOMContentLoaded', function () {

    /* 1) Mobile sidebar toggle */
    var toggle = document.getElementById('sidebarToggle');
    var sidebar = document.getElementById('adminSidebar');
    if (toggle && sidebar) {
        toggle.addEventListener('click', function () {
            sidebar.classList.toggle('open');
            if (sidebar.classList.contains('open')) {
                var bd = document.createElement('div');
                bd.className = 'sidebar-backdrop';
                bd.addEventListener('click', function () {
                    sidebar.classList.remove('open');
                    bd.remove();
                });
                document.body.appendChild(bd);
            } else {
                var old = document.querySelector('.sidebar-backdrop');
                if (old) old.remove();
            }
        });
    }

    /* 2) Delete confirmations: ab sweetalert.js pink confirm dialog
          dikhata hai (native window.confirm hata diya gaya hai) */

    /* 3) Image input live preview (product/category form) */
    var imgInput = document.getElementById('imageInput');
    var imgPreview = document.getElementById('imagePreview');
    if (imgInput && imgPreview) {
        imgInput.addEventListener('change', function () {
            var f = imgInput.files && imgInput.files[0];
            if (f && f.type.match(/^image\//)) {
                imgPreview.src = URL.createObjectURL(f);
                imgPreview.classList.remove('d-none');
            }
        });
    }

    /* 4) Flash alerts auto hide */
    document.querySelectorAll('.alert-dismissible').forEach(function (el) {
        setTimeout(function () {
            try { bootstrap.Alert.getOrCreateInstance(el).close(); } catch (e) {}
        }, 5000);
    });
});
