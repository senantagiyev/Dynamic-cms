<!DOCTYPE html>
<html lang="az">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Mənim Bootstrap Saytım</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        .hero-section {
            background-color: #f8f9fa;
            padding: 60px 0;
            text-align: center;
        }
        .footer {
            background-color: #343a40;
            color: white;
            padding: 40px 0;
            margin-top: 50px;
        }
    </style>
</head>
<body>

    <nav class="navbar navbar-expand-lg navbar-dark bg-dark">
        <div class="container">
            <a class="navbar-brand" href="#">MənimBrendim</a>
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse" id="navbarNav">
                <ul class="navbar-nav ms-auto">
                    <li class="nav-item"><a class="nav-link active" href="#">Ana Səhifə</a></li>
                    <li class="nav-item"><a class="nav-link" href="#">Xidmətlər</a></li>
                    <li class="nav-item"><a class="nav-link" href="#">Məhsullar</a></li>
                    <li class="nav-item"><a class="nav-link" href="#">Əlaqə</a></li>
                </ul>
            </div>
        </div>
    </nav>

    <header class="hero-section">
        <div class="container">
            <h1 class="display-4">Xoş Gəlmisiniz!</h1>
            <p class="lead">Bootstrap ilə sürətli və peşəkar veb-saytların qurulması.</p>
            <a href="#" class="btn btn-primary btn-lg">Daha çox öyrən</a>
        </div>
    </header>

    <section class="container my-5">
        <h2 class="text-center mb-4">Məhsullarımız</h2>
        <div class="row">
            
            <div class="row">
    @foreach($entries as $entry)
        @php 
            // Rahatlıq üçün data massivini dəyişənə çıxarırıq
            $product = $entry['data']; 
        @endphp

        <div class="col-md-4 mb-4">
            <div class="card shadow-sm h-100">
                <img src="{{ isset($product['thumbnail']) ? asset('storage/' . $product['thumbnail']) : 'https://via.placeholder.com/300x200' }}" 
                     class="card-img-top" 
                     alt="{{ $product['title'] ?? 'Məhsul' }}"
                     style="height: 200px; object-fit: cover;">
                
                <div class="card-body d-flex flex-column">
                    <h5 class="card-title text-dark fw-bold">
                        {{ $product['title'] ?? 'Başlıq tapılmadı' }}
                    </h5>

                    <p class="card-text text-muted">
                        {!! Str::limit(strip_tags($product['description'] ?? ''), 100, '...') !!}
                    </p>

                    <div class="mt-auto">
                        <a href="{{ url('mehsul/' . ($product['slug'] ?? '')) }}" class="btn btn-outline-primary w-100">
                            Ətraflı
                        </a>
                    </div>
                </div>
            </div>
        </div>
    @endforeach
</div>
           
        </div>
    </section>

    <section class="bg-light py-5">
        <div class="container">
            <h2 class="text-center mb-4">Üstünlüklərimiz</h2>
            <div class="row text-center">
                <div class="col-md-6 mb-3">
                    <div class="p-4 border rounded bg-white">
                        <h3>Sürət</h3>
                        <p>Kodlarımız optimizasiya olunub və çox sürətli yüklənir.</p>
                    </div>
                </div>
                <div class="col-md-6 mb-3">
                    <div class="p-4 border rounded bg-white">
                        <h3>Dəstək</h3>
                        <p>7/24 texniki dəstək xidmətimizlə yanınızdayıq.</p>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <footer class="footer">
        <div class="container text-center">
            <div class="row">
                <div class="col-md-6">
                    <h5>MənimBrendim</h5>
                    <p>Keyfiyyətli işin tək ünvanı.</p>
                </div>
                <div class="col-md-6">
                    <h5>Sosial Media</h5>
                    <a href="#" class="text-white me-3">Instagram</a>
                    <a href="#" class="text-white me-3">LinkedIn</a>
                    <a href="#" class="text-white">Twitter</a>
                </div>
            </div>
            <hr class="bg-light">
            <p class="mb-0">&copy; 2024 Bütün hüquqlar qorunur.</p>
        </div>
    </footer>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>