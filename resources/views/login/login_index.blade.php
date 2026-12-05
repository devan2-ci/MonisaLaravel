<!DOCTYPE html>
<html lang="en">
	<!--begin::Head-->
	<head><base href="../../../">
		<title>Monisa - Login</title>
		<meta name="description" content="The most advanced Bootstrap Admin Theme on Themeforest trusted by 94,000 beginners and professionals. Multi-demo, Dark Mode, RTL support and complete React, Angular, Vue &amp; Laravel versions. Grab your copy now and get life-time updates for free." />
		<meta name="keywords" content="Metronic, bootstrap, bootstrap 5, Angular, VueJs, React, Laravel, admin themes, web design, figma, web development, free templates, free admin themes, bootstrap theme, bootstrap template, bootstrap dashboard, bootstrap dak mode, bootstrap button, bootstrap datepicker, bootstrap timepicker, fullcalendar, datatables, flaticon" />
		<meta name="viewport" content="width=device-width, initial-scale=1" />
		<meta charset="utf-8" />
		<meta property="og:locale" content="en_US" />
		<meta property="og:type" content="article" />
		<meta property="og:title" content="Metronic - Bootstrap 5 HTML, VueJS, React, Angular &amp; Laravel Admin Dashboard Theme" />
		<meta property="og:url" content="https://keenthemes.com/metronic" />
		<meta property="og:site_name" content="Keenthemes | Metronic" />
        <meta name="csrf-token" content="{{ csrf_token() }}">
		<link rel="canonical" href="https://preview.keenthemes.com/metronic8" />
		<link rel="shortcut icon" href="{{ asset('assets/media/logos/icon-monisa.svg') }}" />
		<!--begin::Fonts-->
		<link rel="preconnect" href="https://fonts.googleapis.com">
		<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
		<link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Manrope:wght@400;500;600;700;800&display=swap" />
		<!--end::Fonts-->
        {{-- Bootstrap Icon --}}
        <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/css/bootstrap.min.css">
        {{-- end::Bootstrap Icon --}}
		<!--begin::Global Stylesheets Bundle(used by all pages)-->
		<link href="{{ asset('assets/plugins/global/plugins.bundle.css') }}" rel="stylesheet" type="text/css" />
		<link href="{{ asset('assets/css/style.bundle.css') }}" rel="stylesheet" type="text/css" />
		<!--end::Global Stylesheets Bundle-->

		<!--begin::Page Custom Styles (new design)-->
		<style>
			:root{
				--gap-blur: 40px;
			}

			*{
				box-sizing: border-box;
			}

			html, body{
				height: 100%;
			}

			body#kt_body{
				font-family: 'Manrope', sans-serif !important;
				letter-spacing: -0.05em;
				background: url('{{ asset("assets/media/images/background1.jpg") }}') no-repeat center center;
				background-size: cover;
			}

			.monisa-shell{
				min-height: 100vh;
				width: 100%;
				display: flex;
				align-items: stretch;
				justify-content: center;
				padding: 28px;
				gap: 24px;
			}

			@media (max-width: 991.98px){
				.monisa-shell{
					flex-direction: column;
					padding: 16px;
				}
			}

			.monisa-panel{
				border-radius: 32px;
				border: 1px solid rgba(255,255,255,0.45);
				-webkit-backdrop-filter: blur(var(--gap-blur));
				backdrop-filter: blur(var(--gap-blur));
				display: flex;
				flex-direction: column;
				justify-content: space-between;
				padding: 56px;
				min-height: calc(100vh - 56px);
			}

			@media (max-width: 991.98px){
				.monisa-panel{
					min-height: auto;
					padding: 32px 24px;
				}
			}

			.monisa-panel--aside{
				flex: 0 1 620px;
				background: rgba(255, 214, 138, 0.28);
			}

			.monisa-panel--form{
				flex: 1 1 620px;
				max-width: 620px;
				background: rgba(255, 255, 255, 0.55);
			}

			/* ---- Aside (left) ---- */
			.monisa-logo img{
				height: 30px;
				display: block;
			}

			.monisa-aside-copy h1{
				font-weight: 800;
				letter-spacing: -0.05em;
				font-size: 3rem;
				line-height: 1.1;
				color: #131313;
				margin-bottom: 20px;
			}

			.monisa-aside-copy p{
				font-weight: 500;
				letter-spacing: -0.02em;
				font-size: 1.15rem;
				line-height: 1.4;
				color: #2b2b2b;
				margin-bottom: 0;
			}

			.monisa-aside-footer{
				font-weight: 600;
				letter-spacing: -0.02em;
				color: #2b2b2b;
				font-size: 0.95rem;
			}

			/* ---- Form (right) ---- */
			.monisa-form-heading h1{
				font-weight: 800;
				letter-spacing: -0.05em;
				font-size: 3rem;
				color: #131313;
				margin-bottom: 14px;
			}

			.monisa-form-heading p{
				font-weight: 500;
				letter-spacing: -0.02em;
				font-size: 1.05rem;
				line-height: 1.4;
				color: #333;
				max-width: 460px;
			}

			.monisa-field{
				margin-bottom: 26px;
			}

			.monisa-field label{
				display: block;
				font-weight: 700;
				letter-spacing: -0.02em;
				font-size: 0.95rem;
				color: #131313;
				margin-bottom: 10px;
			}

			.monisa-field .field-wrap{
				position: relative;
			}

			.monisa-input{
				width: 100%;
				border: 1.5px solid rgba(19,19,19,0.65);
				background: rgba(255,255,255,0.35);
				border-radius: 14px;
				padding: 16px 18px;
				font-family: 'Manrope', sans-serif;
				font-weight: 500;
				letter-spacing: -0.02em;
				font-size: 1rem;
				color: #131313;
				transition: border-color .15s ease, background-color .15s ease;
			}

			.monisa-input:focus{
				outline: none;
				border-color: #131313;
				background: rgba(255,255,255,0.55);
			}

			.monisa-toggle-password{
				position: absolute;
				top: 50%;
				right: 16px;
				transform: translateY(-50%);
				cursor: pointer;
				color: #444;
				font-size: 1.1rem;
				background: none;
				border: none;
				padding: 0;
				line-height: 1;
			}

			.monisa-submit{
				width: 100%;
				background: #131313;
				color: #fff;
				border: none;
				border-radius: 14px;
				padding: 17px 18px;
				font-family: 'Manrope', sans-serif;
				font-weight: 700;
				letter-spacing: -0.03em;
				font-size: 1.05rem;
				margin-top: 6px;
				transition: opacity .15s ease;
			}

			.monisa-submit:hover{
				opacity: .88;
				color: #fff;
			}

			.monisa-form-footer{
				display: flex;
				gap: 24px;
				font-weight: 600;
				letter-spacing: -0.02em;
				font-size: 0.95rem;
			}

			.monisa-form-footer a{
				color: #131313;
				text-decoration: none;
			}

			.monisa-form-footer a:hover{
				text-decoration: underline;
			}
		</style>
		<!--end::Page Custom Styles-->
	</head>
	<!--end::Head-->
	<!--begin::Body-->
	<body id="kt_body" class="bg-body">
		<!--begin::Main-->
		<div class="monisa-shell">
			<!--begin::Authentication - Sign-in -->

			<!--begin::Aside-->
			<div class="monisa-panel monisa-panel--aside">
				<!--begin::Logo (section 1)-->
				<a href="../../demo1/dist/index.html" class="monisa-logo">
					<img alt="Logo" src="{{ asset('assets/media/logos/monisa-logo.svg') }}" />
				</a>
				<!--end::Logo-->
				<!--begin::Copy (section 2)-->
				<div class="monisa-aside-copy">
					<h1>Selamat datang di Dashboard Monisa!</h1>
					<p>Solusi untuk kelola data sekolah secara praktis dan efisien.</p>
				</div>
				<!--end::Copy-->
				<!--begin::Footer (section 3)-->
				<div class="monisa-aside-footer">
					&copy; MONISA 2026
				</div>
				<!--end::Footer-->
			</div>
			<!--end::Aside-->

			<!--begin::Form panel-->
			<div class="monisa-panel monisa-panel--form">
				<!--begin::Heading (section 1)-->
				<div class="monisa-form-heading">
					<h1>Log In</h1>
					<p>Masukkan E-Mail dan password untuk melanjutkan.</p>
				</div>
				<!--end::Heading-->

				<!--begin::Form (section 2)-->
				<form class="form w-100" id="kt_sign_in_form" method="POST" action="{{ route('auth.login') }}">
					@csrf
					<!--begin::Input group-->
					<div class="monisa-field">
						<label for="email">E-mail</label>
						<div class="field-wrap">
							<input class="monisa-input" type="text" name="email" id="email" autocomplete="off" />
						</div>
					</div>
					<!--end::Input group-->
					<!--begin::Input group-->
					<div class="monisa-field">
						<label for="password">Password</label>
						<div class="field-wrap">
							<input class="monisa-input" type="password" name="password" id="password" autocomplete="off" style="padding-right:48px;" />
							<button type="button" class="monisa-toggle-password" onclick="togglePassword()">
								<i id="toggleIcon" class="bi bi-eye-fill"></i>
							</button>
						</div>
					</div>
					<!--end::Input group-->
					<!--begin::Submit button-->
					<button type="submit" class="monisa-submit">
						<span class="indicator-label">Masuk</span>
						<span class="indicator-progress">Please wait...
						<span class="spinner-border spinner-border-sm align-middle ms-2"></span></span>
					</button>
					<!--end::Submit button-->
				</form>
				<!--end::Form-->

				<!--begin::Footer (section 3)-->
				<div class="monisa-form-footer">
					<a href="https://keenthemes.com/support" target="_blank">Pusat bantuan</a>
					<a href="https://keenthemes.com" target="_blank">Kontak</a>
				</div>
				<!--end::Footer-->
			</div>
			<!--end::Form panel-->

			<!--end::Authentication - Sign-in-->
		</div>
		<!--end::Main-->
		<script>var hostUrl = "assets/";</script>
		<!--begin::Javascript-->
		<!--begin::Global Javascript Bundle(used by all pages)-->
		<script src="{{ asset('assets/plugins/global/plugins.bundle.js') }}"></script>
		<script src="{{ asset('assets/js/scripts.bundle.js') }}"></script>
		<!--end::Global Javascript Bundle-->
		<!--begin::Page Custom Javascript(used by this page)-->
		<script src="{{ asset('assets/js/custom/authentication/sign-in/general.js') }}"></script>
		<!--end::Page Custom Javascript-->
		<!--end::Javascript-->
        <script src="https://code.jquery.com/jquery-3.7.1.min.js" integrity="sha256-/JqT3SQfawRcv/BIHPThkBvs0OEvtFFmqPF/lYI/Cxo=" crossorigin="anonymous"></script>
        <script>
        $().ready(function(){
            // $('.swal2-confirm').click(function(){

            // });
        });

        function togglePassword() {
            const password = document.getElementById("password");
            if (password.type === "password") {
                password.type = "text";
                $('#toggleIcon').removeClass("bi bi-eye-fill");
                $('#toggleIcon').addClass('bi bi-eye-slash-fill');
            } else {
                password.type = "password";
                $('#toggleIcon').removeClass('bi bi-eye-slash-fill');
                $('#toggleIcon').addClass("bi bi-eye-fill");
            }
        }

        function signIn(){
            let form = $('#kt_sign_in_form')[0];
            let formData = new FormData(form);

            $.ajax({
                url: "",   // endpoint Laravel (UserAjaxController@index)
                type: 'POST',
                data: formData,
                processData: false,
                contentType: false,
                cache: false,
                enctype: 'multipart/form-data',
                headers: {
                    'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
                },
                success: function(response) {

                },
                error: function (xhr, err, thrownError) {
                    if(xhr.status === 422){
                        let res = xhr.responseJSON;

                        // gabungkan error jadi list HTML
                        let errorList = "<ul style='text-align:center'>";
                        for(let field in res.errors){
                            res.errors[field].forEach(msg => {
                                errorList += `<li style="font-size:16px;">${msg.en} <br><small>(${msg.id})</small></li>`;
                            });
                        }
                        errorList += "</ul>";

                        Swal.fire({
                            icon: "warning",
                            title: `<div style="font-size:20px; font-weight:bold;">
                                ${res.message.en}
                                <small style="font-size:13px; color:#666;">(${res.message.id})</small>
                            </div>`,
                            html: errorList
                        });
                    }else{
                        Swal.fire({
                            icon: "warning",
                            title: "Warning",
                            text: xhr.responseJSON.message
                        });
                    }
                }
            });
        }
        </script>
	</body>
	<!--end::Body-->
</html>