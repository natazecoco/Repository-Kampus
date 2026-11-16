
<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Technical Whitelist
    |--------------------------------------------------------------------------
    |
    | Istilah di dalam daftar ini dipertahankan dalam bentuk aslinya
    | agar tidak berubah akibat stopword removal dan stemming Sastrawi.
    |
    */

    'terms' => [
        // Artificial Intelligence dan Machine Learning
        'artificial intelligence',
        'machine learning',
        'deep learning',

        // Recommendation Systems
        'recommendation system',
        'recommendation systems',
        'collaborative filtering',
        'content based',

        // Natural Language Processing
        'natural language processing',

        // Information Retrieval
        'tf idf',

        // Singkatan teknis
        'ai',
        'nlp',
        'api',

        // Human-Computer Interaction dan User Experience
        'user experience',
        'pengalaman pengguna',
        'user interface',
        'desain antarmuka',

        // Restaurant Information Systems dan Self-service
        'sistem informasi restoran',
        'sistem pemesanan makanan',
        'pemesanan online',
        'pemesanan mandiri',
        'teknologi swalayan',

        // Psikologi dan Digital Well-being
        'dukungan sosial',
        'kesejahteraan psikologis',
        'kesepian',
        'kedukaan',
        'kelelahan digital',
    ],
];
