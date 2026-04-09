<?php
require_once __DIR__ . '/account_helpers.php';

$headerUserName = htmlspecialchars($_SESSION['user_name'] ?? 'Pengguna', ENT_QUOTES, 'UTF-8');
$headerUserEmail = htmlspecialchars($_SESSION['user_email'] ?? '-', ENT_QUOTES, 'UTF-8');
$headerAvatar = htmlspecialchars(getAvatarUrl($_SESSION['user_avatar'] ?? null), ENT_QUOTES, 'UTF-8');
?>
<div class="header-top">
				<!-- START MOBILE MENU TRIGGER -->
				<ul class="mobile-only navbar-nav nav-left">
					<li class="nav-item">
						<a href="javascript:void(0)" data-toggle-state="aside-left-open">
							<i class="icon dripicons-align-left"></i>
						</a>
					</li>
				</ul>
				<!-- END MOBILE MENU TRIGGER -->
				<div class="container">
					<div class="row">
						<div class="col-sm-12 col-lg-6">
							<ul class="site-logo">
								<li>
									<!-- START LOGO -->
									<a href="dashboard.php">
										
											<h1 class="brand-text">eSMMB STRIDE</h1>
										
										
									</a>
									<!-- END LOGO -->
								</li>
							</ul>
						</div>
						<div class="col-lg-6">
							<!-- START TOP TOOLBAR WRAPPER -->
						<div class="top-toolbar-wrapper">
							<nav class="top-toolbar navbar flex-nowrap">
								<ul class="navbar-nav nav-right">
									
									
									<li class="nav-item dropdown dropdown-menu-lg">
										<a class="nav-link nav-pill user-avatar" data-toggle="dropdown" href="#" role="button" aria-haspopup="true" aria-expanded="false">
											<img src="<?= $headerAvatar ?>" class="w-35 rounded-circle" alt="<?= $headerUserName ?>">
										</a>
										<div class="dropdown-menu dropdown-menu-right dropdown-menu-accout">
											<div class="dropdown-header pb-3">
												<div class="media d-user">
													<img class="align-self-center mr-3 w-40 rounded-circle" src="<?= $headerAvatar ?>" alt="<?= $headerUserName ?>">
													<div class="media-body">
														<h5 class="mt-0 mb-0"><?= $headerUserName ?></h5>
														<span><?= $headerUserEmail ?></span>
													</div>
												</div>
											</div>
											<a class="dropdown-item" href="profile.php"><i class="icon dripicons-user"></i> Profil Saya</a>
											<a class="dropdown-item" href="profile.php#avatar-section"><i class="icon dripicons-camera"></i> Tukar Avatar</a>
											<a class="dropdown-item" href="profile.php#security-section"><i class="icon dripicons-lock"></i> Tukar Katalaluan</a>
											<div class="dropdown-divider"></div>
											<a class="dropdown-item" href="logout.php"><i class="icon dripicons-lock-open"></i> Sign Out</a>
										</div>
									</li>
									
								</ul>
							</nav>
						</div>
					<!-- END TOP TOOLBAR WRAPPER -->
						</div>
					</div>
				</div>
				<!-- START MOBILE TOOLBAR TRIGGER -->
				<ul class="mobile-only navbar-nav nav-right">
					<li class="nav-item">
						<a href="javascript:void(0)" data-toggle-state="mobile-topbar-toggle">
							<i class="icon dripicons-dots-3 rotate-90"></i>
						</a>
					</li>
				</ul>
				<!-- END MOBILE TOOLBAR TRIGGER -->
			</div>
