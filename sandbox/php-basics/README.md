# PHP Basics Sandbox

Изолированные упражнения к первой части лабораторной № 3. Эти файлы не являются частью Symfony-приложения и не подключаются к `plain-php/`.

Из корня `php-web-course`:

```bash
php -v
php -r "echo 'PHP ', PHP_VERSION, PHP_EOL;"
php -l sandbox/php-basics/01-procedural.php
php -l sandbox/php-basics/02-web.php
php -l sandbox/php-basics/03-oop.php
php sandbox/php-basics/01-procedural.php
php sandbox/php-basics/03-oop.php
```

Для примера с HTTP-запросом запустить встроенный сервер:

```bash
php -S 127.0.0.1:8080 -t sandbox/php-basics
```

Открыть `http://127.0.0.1:8080/02-web.php?name=Anna`.

`php -S` используется только для учебного примера, а не как production-сервер.
