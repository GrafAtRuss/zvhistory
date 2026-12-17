# История просмотра

Компонент Joomla 6 (и 5.1+): общая история просмотра приложений «Звёздочка» по id пользователя ВКонтакте.

Установка по URL:

https://raw.githubusercontent.com/GrafAtRuss/zvhistory/main/dist/pkg_zvhistory-1.0.3.zip

Ключ API по умолчанию: `c4e8a1b09f6d2745ab31e0c87d5f2a64`

Заголовок: `X-Zvhistory-Key`

Прочитать историю:

`GET /index.php?option=com_zvhistory&task=history.pull&vkid=123`

Записать и слить с уже сохранённой:

`POST /index.php?option=com_zvhistory&task=history.push`

```json
{"vkid":123,"taste":{"tags":{"мульт":2},"authors":{},"finished":["youtube:dQw4w9wgxcQ"],"progress":{"vk:-1_2":{"t":95,"d":600,"at":1765900000}}}}
```

Ответ: `{"ok":true,"vkid":123,"taste":{...}}`

Без id ВКонтакте приложение историю на сайт не отправляет.
