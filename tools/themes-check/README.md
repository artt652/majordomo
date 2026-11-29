# Проверка шага 1 (вынос правил из файлов Bootstrap)

Эта папка нужна только для проверки и в PR не войдёт. Сам шаг 1 лежит в ветке
`themes/step1-vendor-split`, а ветка `themes/step1-check` — это тот же коммит плюс эта папка.

## Подготовка

```sh
git clone -b alpha https://github.com/sergejey/majordomo alpha
git clone -b themes/step1-check https://github.com/artt652/majordomo step1
pip install playwright tinycss2
python3 -m playwright install chromium
```

## 1. Внешний вид не изменился

```sh
python3 step1/tools/themes-check/check.py alpha step1
```

Скрипт собирает страницу из шаблонов админки alpha: `panel.html` и остальные шаблоны,
без скриптов и внешних ресурсов. Эта страница открывается дважды, один раз с CSS alpha,
второй раз с CSS ветки. Так проверяются три темы: светлая и тёмная темы админки
и тёмная тема главной страницы, на ширине 375 и 1300 px.

Затем сравниваются все вычисленные стили каждого элемента, включая `::before` и `::after`.
Не сравниваются только `transition*`. Если всё совпадает, в конце будет `OK: no differences`.
Иначе скрипт выводит первые отличия: шаблон, элемент и свойство.

Если Chromium уже установлен, можно указать его вместо загрузки:
`--chrome /usr/bin/google-chrome`.

## 2. Тёмный custom.css получен из файла alpha, а не написан вручную

```sh
python3 step1/tools/themes-check/gencustom.py \
  alpha/3rdparty/bootstrap/css/bootstrap_dark_admin.css \
  step1/3rdparty/bootstrap/css/darkly.css \
  /tmp/dark.css step1/tools/themes-check/dark_reset.css
tail -n +2 step1/css/themes/admin/bs3/dark/custom.css | diff - /tmp/dark.css && echo identical
```

Генератор выписывает только те объявления, которые отличаются от оригинального Darkly,
и порядок каскада при этом сохраняется. `dark_reset.css` возвращает свойства Darkly,
которые в нашей тёмной теме были удалены.

## 3. Оригиналы Darkly

- `3rdparty/bootstrap/css/darkly.css` — это bootswatch 3.4.1 (`npm pack bootswatch@3.4.1`,
  `darkly/bootstrap.css`). Убрана только первая строка с импортом Google Fonts,
  чтобы тема работала без интернета.
- `3rdparty/bootstrap/css/darkly-3.3.2.min.css` — это bootswatch 3.3.2 (`darkly/bootstrap.min.css`).
  Импорт Google Fonts закомментирован так же, как было в alpha.
- `css/themes/admin/bs3/light/custom.css` и `css/themes/home/bs3/dark/custom.css` —
  это строки из прежних файлов, перенесённые без изменений. Сверху добавлен один комментарий.
