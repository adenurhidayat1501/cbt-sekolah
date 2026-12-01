<!-- Navbar -->
<nav class="main-header navbar navbar-expand navbar-white navbar-light shadow">
    <!-- Left navbar links -->
    <ul class="navbar-nav">
        <li class="nav-item">
            <a class="nav-link" data-widget="pushmenu" href="#" role="button"><i class="fas fa-bars"></i></a>
        </li>

        <li class="nav-item d-flex align-items-center">
            <?php if ($this->ion_auth->is_admin()) : ?>
                <a href="<?= base_url('datatahun') ?>" class="badge badge-light border px-3 py-2 text-dark font-weight-bold shadow-sm" style="font-size: 13px; border-radius: 9999px; text-decoration: none;" title="Klik untuk mengelola Tahun Pelajaran & Semester">
                    <i class="fas fa-calendar-alt text-primary mr-1"></i>
                    TP: <?= isset($tp_active) ? $tp_active->tahun : "Belum di set" ?> &bull; Smt: <?= isset($smt_active) ? $smt_active->nama_smt : "Belum di set" ?>
                    <i class="fas fa-cog text-muted ml-1" style="font-size: 11px;"></i>
                </a>
            <?php else : ?>
                <span class="badge badge-light border px-3 py-2 text-dark font-weight-bold shadow-sm" style="font-size: 13px; border-radius: 9999px;">
                    <i class="fas fa-calendar-alt text-primary mr-1"></i>
                    TP: <?= isset($tp_active) ? $tp_active->tahun : "Belum di set" ?> &bull; Smt: <?= isset($smt_active) ? $smt_active->nama_smt : "Belum di set" ?>
                </span>
            <?php endif; ?>
        </li>

        <!--
		<div class="nav-item dropdown">
			<a class="nav-link dropdown-toggle" href="#" id="navbarTahun" data-toggle="dropdown">
				TP: <?= isset($tp_active) ? $tp_active->tahun : "Belum di set" ?>
			</a>

			<?= form_open('dashboard/gantiTahun', array('id' => 'updatetp')) ?>
			<div class="dropdown-list dropdown-menu shadow animated--grow-in" aria-labelledby="navbarTahun">
				<h6 class="dropdown-header">
					Tahun Pelajaran
				</h6>
				<?php
        $no = 1;
        foreach ($tp as $row) : ?>
					<div class="dropdown-divider"></div>
					<?= form_hidden('id_tp[' . $no . ']', $row->id_tp) ?>
					<input type="hidden" name="tahun[<?= $no; ?>]" value="<?= $row->tahun; ?>" class="form-control">
					<button id="tahun<?= $row->id_tp; ?>" value="<?= $row->id_tp; ?>" class="tahun-dropdown dropdown-item"
							type="submit">
						<?php
            echo $row->tahun;
            if ($row->active == 1) {
                echo '<i class="fas fa-check fa-sm fa-fw text-success ml-3"></i>';
            };
            ?>
					</button>
					<?php
            $no++;
        endforeach;
        ?>
				<div class="dropdown-divider"></div>
				<a class="dropdown-item text-center text-black" href="#">
					<i class="fas fa-calendar-alt fa-fw mr-2 text-black"></i>
					Edit Tahun
				</a>
			</div>
			<?= form_close() ?>
		</div>

		<div class="nav-item dropdown">
			<a class="nav-link dropdown-toggle" href="#" id="navbarSemester" role="button" data-toggle="dropdown">
				Smt: <?= isset($smt_active) ? $smt_active->smt : "Belum di set" ?>
			</a>
			<?= form_open('dashboard/gantiSemester', array('id' => 'updatesmt')) ?>
			<div class="dropdown-list dropdown-menu shadow animated--grow-in" aria-labelledby="navbarSemester">
				<h6 class="dropdown-header">
					Semester Aktif
				</h6>
				<?php
        $no = 1;
        foreach ($smt as $r) : ?>
					<div class="dropdown-divider"></div>
					<?= form_hidden('id_smt[' . $no . ']', $r->id_smt) ?>
					<input type="hidden" name="smt[<?= $no; ?>]" value="<?= $r->smt; ?>" class="form-control">
					<button id="smt<?= $r->id_smt; ?>" value="<?= $r->id_smt; ?>" class="dropdown-item" type="submit">
						<?php
            echo $r->smt;
            if ($r->active == 1) {
                echo '<i class="fas fa-check fa-sm fa-fw text-success ml-3"></i>';
            };
            ?>
					</button>
					<?php
            $no++;
        endforeach;
        ?>
			</div>
			<?= form_close() ?>
		</div>

		<!--
	<li class="nav-item d-none d-sm-inline-block">
		<a href="#" class="nav-link">Home</a>
	</li>
	<li class="nav-item d-none d-sm-inline-block">
		<a href="#" class="nav-link">Contact</a>
	</li>
	-->
    </ul>

    <!-- SEARCH FORM -->
    <!--
    <form class="form-inline ml-3">
        <div class="input-group input-group-sm">
            <input class="form-control form-control-navbar" type="search" placeholder="Search" aria-label="Search">
            <div class="input-group-append">
                <button class="btn btn-navbar" type="submit">
                    <i class="fas fa-search"></i>
                </button>
            </div>
        </div>
    </form>
    -->

    <!-- Right navbar links -->
    <ul class="navbar-nav ml-auto">
        <!-- Messages Dropdown Menu -->
        <!--
        <li class="nav-item dropdown">
            <a class="nav-link" data-toggle="dropdown" href="#">
                <i class="far fa-comments"></i>
                <span class="badge badge-danger navbar-badge">3</span>
            </a>
            <div class="dropdown-menu dropdown-menu-lg dropdown-menu-right">
                <a href="#" class="dropdown-item">
                    <div class="media">
                        <img src="dist/img/user1-128x128.jpg" alt="User Avatar" class="img-size-50 mr-3 img-circle">
                        <div class="media-body">
                            <h3 class="dropdown-item-title">
                                Brad Diesel
                                <span class="float-right text-sm text-danger"><i class="fas fa-star"></i></span>
                            </h3>
                            <p class="text-sm">Call me whenever you can...</p>
                            <p class="text-sm text-muted"><i class="far fa-clock mr-1"></i> 4 Hours Ago</p>
                        </div>
                    </div>
                </a>
                <div class="dropdown-divider"></div>
                <a href="#" class="dropdown-item">
                    <div class="media">
                        <img src="dist/img/user8-128x128.jpg" alt="User Avatar" class="img-size-50 img-circle mr-3">
                        <div class="media-body">
                            <h3 class="dropdown-item-title">
                                John Pierce
                                <span class="float-right text-sm text-muted"><i class="fas fa-star"></i></span>
                            </h3>
                            <p class="text-sm">I got your message bro</p>
                            <p class="text-sm text-muted"><i class="far fa-clock mr-1"></i> 4 Hours Ago</p>
                        </div>
                    </div>
                </a>
                <div class="dropdown-divider"></div>
                <a href="#" class="dropdown-item">
                    <div class="media">
                        <img src="dist/img/user3-128x128.jpg" alt="User Avatar" class="img-size-50 img-circle mr-3">
                        <div class="media-body">
                            <h3 class="dropdown-item-title">
                                Nora Silvester
                                <span class="float-right text-sm text-warning"><i class="fas fa-star"></i></span>
                            </h3>
                            <p class="text-sm">The subject goes here</p>
                            <p class="text-sm text-muted"><i class="far fa-clock mr-1"></i> 4 Hours Ago</p>
                        </div>
                    </div>
                </a>
                <div class="dropdown-divider"></div>
                <a href="#" class="dropdown-item dropdown-footer">See All Messages</a>
            </div>
        </li>
        -->
        <!-- Notifications Dropdown Menu -->
        <!--
        <li class="nav-item dropdown">
            <a class="nav-link" data-toggle="dropdown" href="#">
                <i class="far fa-bell"></i>
                <span class="badge badge-warning navbar-badge">15</span>
            </a>
            <div class="dropdown-menu dropdown-menu-lg dropdown-menu-right">
                <span class="dropdown-item dropdown-header">15 Notifications</span>
                <div class="dropdown-divider"></div>
                <a href="#" class="dropdown-item">
                    <i class="fas fa-envelope mr-2"></i> 4 new messages
                    <span class="float-right text-muted text-sm">3 mins</span>
                </a>
                <div class="dropdown-divider"></div>
                <a href="#" class="dropdown-item">
                    <i class="fas fa-users mr-2"></i> 8 friend requests
                    <span class="float-right text-muted text-sm">12 hours</span>
                </a>
                <div class="dropdown-divider"></div>
                <a href="#" class="dropdown-item">
                    <i class="fas fa-file mr-2"></i> 3 new reports
                    <span class="float-right text-muted text-sm">2 days</span>
                </a>
                <div class="dropdown-divider"></div>
                <a href="#" class="dropdown-item dropdown-footer">See All Notifications</a>
            </div>
        </li>
        -->
        <!--
		<li class="nav-item dropdown no-arrow">
			<a class="nav-link dropdown-toggle" href="#" id="alertsDropdown" role="button" data-toggle="dropdown"
			   aria-haspopup="true" aria-expanded="false">
				<i class="fas fa-desktop fa-fw mr-2 text-gray-600"></i>
				<span class="text-gray-600">SERVER</span>
			</a>
			<div class="dropdown-menu" aria-labelledby="dropdownMenuButton" style="">
				<a class="dropdown-item" href="#">SERVER</a>
				<div class="dropdown-divider"></div>
				<a class="dropdown-item" href="#">LOKAL</a>
			</div>
		</li>
		<li class="nav-item">
			<a class="nav-link" data-widget="control-sidebar" data-slide="true" href="#" role="button">
				<i class="fas fa-th-large"></i>
			</a>
		</li>
		-->
        <?php if ($this->ion_auth->is_admin()) : ?>
        <li class="nav-item dropdown mr-2" id="sec-alert-nav">
            <a class="nav-link" data-toggle="dropdown" href="#" title="Notifikasi Keamanan & Anti-Hack">
                <i class="fas fa-shield-alt text-danger"></i>
                <span class="badge badge-danger navbar-badge d-none" id="sec-alert-badge">0</span>
            </a>
            <div class="dropdown-menu dropdown-menu-lg dropdown-menu-right shadow" style="min-width: 310px;">
                <span class="dropdown-header d-flex justify-content-between align-items-center">
                    <span><b>Peringatan Keamanan</b></span>
                    <a href="#" id="btn-sec-bell-readall" class="small text-primary">Tandai Dibaca</a>
                </span>
                <div class="dropdown-divider"></div>
                <div id="sec-alert-list" style="max-height: 280px; overflow-y: auto;">
                    <span class="dropdown-item text-muted text-sm text-center py-3">Belum ada peringatan baru</span>
                </div>
                <div class="dropdown-divider"></div>
                <a href="<?= base_url('cbtsecurity') ?>" class="dropdown-item dropdown-footer font-weight-bold text-danger">
                    <i class="fas fa-shield-alt mr-1"></i> Buka Pusat Keamanan &amp; Log
                </a>
            </div>
        </li>
        <?php endif; ?>
        <li class="nav-item d-flex align-items-center">
            <div id="live-clock" class="badge badge-light border px-3 py-2 text-primary font-weight-bold shadow-sm" style="font-size: 13px; border-radius: 9999px;"></div>
        </li>
    </ul>

</nav>
<?php if ($this->ion_auth->is_admin()) : ?>
<script>
    var lastSecAlertVer = '';
    var lastSecAlertMaxId = 0;

    function escBellHtml(str) {
        return String(str == null ? '' : str)
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;');
    }

    function playSecAlertChime() {
        try {
            var AudioCtx = window.AudioContext || window.webkitAudioContext;
            if (!AudioCtx) return;
            var ctx = new AudioCtx();
            var osc = ctx.createOscillator();
            var gain = ctx.createGain();
            osc.type = 'triangle';
            osc.frequency.value = 920;
            gain.gain.value = 0.06;
            osc.connect(gain);
            gain.connect(ctx.destination);
            osc.start();
            setTimeout(function () {
                try {
                    osc.stop();
                    if (ctx.close) ctx.close();
                } catch (e) {}
            }, 220);
        } catch (e) {}
    }

    function renderSecBellDropdown(unreadCount, alerts) {
        var $badge = $('#sec-alert-badge');
        var $list = $('#sec-alert-list');
        if (unreadCount > 0) {
            $badge.text(unreadCount > 99 ? '99+' : unreadCount).removeClass('d-none');
        } else {
            $badge.text('0').addClass('d-none');
        }

        if (!Array.isArray(alerts) || alerts.length === 0) {
            $list.html('<span class="dropdown-item text-muted text-sm text-center py-3">Tidak ada peringatan baru</span>');
            return;
        }

        var html = '';
        alerts.forEach(function (a) {
            var iconCls = a.category === 'HACK' ? 'fas fa-user-secret text-danger' : 'fas fa-exclamation-triangle text-warning';
            var actor = a.actor_name || a.username || a.ip_address || 'Guest';
            html += '<a href="' + base_url + 'cbtsecurity" class="dropdown-item text-wrap py-2 border-bottom">' +
                '<div class="d-flex justify-content-between align-items-center">' +
                '<span class="text-sm font-weight-bold"><i class="' + iconCls + ' mr-1"></i> ' + escBellHtml(a.event_type) + '</span>' +
                '<small class="text-muted">' + escBellHtml((a.created_at || '').slice(11, 16)) + '</small>' +
                '</div>' +
                '<div class="small text-dark">' + escBellHtml(actor) + ' (' + escBellHtml(a.ip_address) + ')</div>' +
                '</a>';
        });
        $list.html(html);
    }

    function fetchSecBellAlerts(showToastOnNew) {
        $.ajax({
            url: base_url + 'cbtsecurity/unread_alerts',
            type: 'GET',
            dataType: 'JSON',
            cache: false,
            success: function (res) {
                if (!res || !res.status) return;
                var cnt = parseInt(res.unread_count || 0, 10);
                var alerts = res.alerts || [];
                renderSecBellDropdown(cnt, alerts);

                var latest = alerts.length > 0 ? alerts[0] : null;
                var latestId = latest ? parseInt(latest.id_log || 0, 10) : 0;
                if (showToastOnNew && latestId > lastSecAlertMaxId && cnt > 0) {
                    playSecAlertChime();
                    if (typeof toastr !== 'undefined') {
                        toastr.error(
                            escBellHtml(latest.event_type + ': ' + (latest.detail || latest.ip_address)).slice(0, 140),
                            'Peringatan Keamanan (' + escBellHtml(latest.category) + ')'
                        );
                    }
                }
                if (latestId > lastSecAlertMaxId) {
                    lastSecAlertMaxId = latestId;
                }
            }
        });
    }

    function checkSecurityBellAlerts(forceFetch) {
        $.ajax({
            url: base_url + 'uploads/temp/sec_alert_ver.txt',
            type: 'GET',
            dataType: 'text',
            cache: false,
            timeout: 4000,
            success: function (raw) {
                var ver = String(raw == null ? '' : raw).trim();
                var cnt = parseInt((ver.split(':')[0] || '0'), 10);
                var maxId = parseInt((ver.split(':')[1] || '0'), 10);

                if (forceFetch || ver !== lastSecAlertVer) {
                    var hadPrev = lastSecAlertVer !== '';
                    lastSecAlertVer = ver;
                    if (cnt > 0) {
                        fetchSecBellAlerts(hadPrev && maxId > lastSecAlertMaxId);
                    } else {
                        renderSecBellDropdown(0, []);
                    }
                }
            }
        });
    }

    $(document).ready(function () {
        setTimeout(function () { checkSecurityBellAlerts(true); }, 1200);
        setInterval(function () { checkSecurityBellAlerts(false); }, 25000);

        $('#btn-sec-bell-readall').on('click', function (e) {
            e.preventDefault();
            e.stopPropagation();
            var payload = {};
            payload['<?= $this->security->get_csrf_token_name() ?>'] = '<?= $this->security->get_csrf_hash() ?>';
            $.ajax({
                url: base_url + 'cbtsecurity/mark_read',
                type: 'POST',
                dataType: 'JSON',
                data: payload,
                success: function (res) {
                    if (res && res.status) {
                        lastSecAlertVer = '0:0';
                        renderSecBellDropdown(0, []);
                    }
                }
            });
        });
    });
</script>
<?php endif; ?>