@extends('layouts.login')

@section('content')
    <!--
        Estructura general del login:
        - Grid de 2 columnas:
            1) Izquierda: acceso con Microsoft (cuenta institucional)
            2) Derecha: imagen a altura completa
        - En móvil, la imagen se coloca arriba automáticamente (media query en el layout)
    -->
    <div class="auth-page">
        <div class="auth-grid">
            <!-- Columna izquierda: panel de acceso -->
            <div class="auth-panel">
                <div class="auth-card">
                    <div class="auth-header">
                        <img src="{{ asset('images/escudoArma.png') }}" alt="Escudo de Salamanca" class="auth-logo">
                        <h1 class="auth-title">SISTEMA DE CASA DE LA CULTURA</h1>
                        <p class="auth-subtitle">Accede al sistema de Casa de la Cultura de Salamanca, Guanajuato
                        </p>
                    </div>

                    @if (session('error'))
                        <div class="alert alert-danger" role="alert">{{ session('error') }}</div>
                    @endif

                    <!-- Único acceso: cuenta institucional de Microsoft -->
                    <div class="form-field" style="margin-top: 8px;">
                        <a href="{{ route('loginMicrosoft') }}" class="btn-primary-login btn-microsoft">
                            <svg width="18" height="18" viewBox="0 0 21 21" aria-hidden="true">
                                <rect x="1" y="1" width="9" height="9" fill="#f25022" />
                                <rect x="11" y="1" width="9" height="9" fill="#7fba00" />
                                <rect x="1" y="11" width="9" height="9" fill="#00a4ef" />
                                <rect x="11" y="11" width="9" height="9" fill="#ffb900" />
                            </svg>
                            Iniciar sesión con Microsoft
                        </a>
                        <p class="auth-subtitle" style="margin-top: 12px; text-align: center;">
                            Usa tu cuenta institucional. Si no tienes acceso, contacta al administrador.
                        </p>
                    </div>
                </div>
            </div>

            <!-- Columna derecha: ilustración a pantalla completa -->
            <div class="auth-illustration" style="background-image: url('{{ asset('images/cultura.jpg') }}');"></div>
        </div>
    </div>
@endsection

@section('scripts')
    <style>
        .btn-microsoft {
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 10px;
            text-decoration: none;
        }

        .btn-microsoft svg {
            background: #fff;
            padding: 2px;
            border-radius: 3px;
            box-sizing: content-box;
        }
    </style>
@endsection
