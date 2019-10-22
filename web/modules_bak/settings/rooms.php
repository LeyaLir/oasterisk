     <ul class="nav nav-tabs" role="tablist">
      <li class="nav-item">
       <a class="nav-link active" data-toggle="tab" href="#trunk-sip" role="tab">Профили конференц-комнат</a>
      </li>
      <li class="nav-item">
       <a class="nav-link" data-toggle="tab" href="#trunk-h323" role="tab">Профили пользователей</a>
      </li>
      <li class="nav-item">
       <a class="nav-link" data-toggle="tab" href="#trunk-fxo" role="tab">Меню конференц-комнат</a>
      </li>
     </ul>
     <div class="tab-content">
      <div class="tab-pane active" id="trunk-sip" role="tabpanel">
       <div class="row">
        <div class="col-sm-12 col-md-6 col-lg-8">
         <div class="form-group row">
          <label for="sip-trunk-name" class="col-5 col-form-label">Наименование профиля
          </label>
          <div class="col-7">
           <input class="form-control" type="text" value="Обычная конференц-комната" id="sip-ext-ip">
          </div>
         </div>
         <div class="form-group row">
          <label for="sip-trunk-name" class="col-5 col-form-label">Количество участников конференции
          </label>
          <div class="col-7">
           <input class="form-control" type="text" value="0" id="sip-ext-ip">
          </div>
         </div>
         <div class="form-group row">
          <div class="col">
           <label class="custom-control custom-checkbox">
            <input type="checkbox" class="custom-control-input" id="net-by-the-net">
            <span class="custom-control-indicator"></span>
            <span class="custom-control-description col">Записывать конференцию
             <span class="badge badge-pill badge-info" data-toggle="popover" data-placement="top" title="Записывать конференцию" data-content="Включает аудио запись конференции. По умолчанию имя записи формируется как confbgidge-<имя профиля>-<дата_время>.wav и рекомендуется использовать функцию CONFBRIDGE() для установки значения файла аудиозаписи." data-trigger='hover' data-html=true>?</span>
            </span>
           </label>
          </div>
         </div>
         <div class="form-group row">
          <label for="sip-trunk-name" class="col-5 col-form-label">Режим видео
          </label>
          <div class="input-group col-7">
           <select class="custom-select col-12" id="sip-fax-context">
            <option value="none">Отключено</option>
            <option value="follow_talker">Текущий говорящий участник</option>
            <option value="last_marked">Последний ключевой пользователь</option>
            <option value="first_marked">Первый ключевой пользователь</option>
           </select>
          </div>
         </div>
         <div class="form-group row">
          <label for="sip-trunk-name" class="col-5 col-form-label">Произвольное звуковое оповещение при подключении
          </label>
          <div class="input-group col-7">
           <select class="custom-select col-12" id="sip-fax-context">
            <option value="">Не используется</option>
           </select>
          </div>
         </div>
         <div class="form-group row">
          <label for="sip-trunk-name" class="col-5 col-form-label">Произвольное звуковое оповещение при отключении
          </label>
          <div class="input-group col-7">
           <select class="custom-select col-12" id="sip-fax-context">
            <option value="">Не используется</option>
           </select>
          </div>
         </div>
         <div class="form-group row">
          <label for="sip-trunk-name" class="col-5 col-form-label">Произвольное звуковое оповещение при подключении до имени
          </label>
          <div class="input-group col-7">
           <select class="custom-select col-12" id="sip-fax-context">
            <option value="">Не используется</option>
           </select>
          </div>
         </div>
         <div class="form-group row">
          <label for="sip-trunk-name" class="col-5 col-form-label">Произвольное звуковое оповещение при отключении до имени
          </label>
          <div class="input-group col-7">
           <select class="custom-select col-12" id="sip-fax-context">
            <option value="">Не используется</option>
           </select>
          </div>
         </div>
         <div class="form-group row">
          <label for="sip-trunk-name" class="col-5 col-form-label">Произвольное звуковое оповещение при выкидывании
          </label>
          <div class="input-group col-7">
           <select class="custom-select col-12" id="sip-fax-context">
            <option value="">Не используется</option>
           </select>
          </div>
         </div>
         <div class="form-group row">
          <label for="sip-trunk-name" class="col-5 col-form-label">Произвольное звуковое оповещение при отключении звука
          </label>
          <div class="input-group col-7">
           <select class="custom-select col-12" id="sip-fax-context">
            <option value="">Не используется</option>
           </select>
          </div>
         </div>
         <div class="form-group row">
          <label for="sip-trunk-name" class="col-5 col-form-label">Произвольное звуковое оповещение при включении звука
          </label>
          <div class="input-group col-7">
           <select class="custom-select col-12" id="sip-fax-context">
            <option value="">Не используется</option>
           </select>
          </div>
         </div>
         <div class="form-group row">
          <label for="sip-trunk-name" class="col-5 col-form-label">Произвольное звуковое оповещение о количестве участников
          </label>
          <div class="input-group col-7">
           <select class="custom-select col-12" id="sip-fax-context">
            <option value="">Не используется</option>
           </select>
          </div>
         </div>
         <div class="form-group row">
          <label for="sip-trunk-name" class="col-5 col-form-label">Произвольное звуковое оповещение при единственном участнике
          </label>
          <div class="input-group col-7">
           <select class="custom-select col-12" id="sip-fax-context">
            <option value="">Не используется</option>
           </select>
          </div>
         </div>
         <div class="form-group row">
          <label for="sip-trunk-name" class="col-5 col-form-label">Произвольное звуковое оповещение при двух участниках
          </label>
          <div class="input-group col-7">
           <select class="custom-select col-12" id="sip-fax-context">
            <option value="">Не используется</option>
           </select>
          </div>
         </div>
         <div class="form-group row">
          <label for="sip-trunk-name" class="col-5 col-form-label">Произвольное звуковое оповещение при ожидании ключевого пользователя
          </label>
          <div class="input-group col-7">
           <select class="custom-select col-12" id="sip-fax-context">
            <option value="">Не используется</option>
           </select>
          </div>
         </div>
         <div class="form-group row">
          <label for="sip-trunk-name" class="col-5 col-form-label">Произвольное звуковое оповещение при запросе пин-кода
          </label>
          <div class="input-group col-7">
           <select class="custom-select col-12" id="sip-fax-context">
            <option value="">Не используется</option>
           </select>
          </div>
         </div>
         <div class="form-group row">
          <label for="sip-trunk-name" class="col-5 col-form-label">Произвольное звуковое оповещение при неверном вводе пин-кода
          </label>
          <div class="input-group col-7">
           <select class="custom-select col-12" id="sip-fax-context">
            <option value="">Не используется</option>
           </select>
          </div>
         </div>
         <div class="form-group row">
          <label for="sip-trunk-name" class="col-5 col-form-label">Произвольное звуковое оповещение при попытке подключения к закрытой комнате
          </label>
          <div class="input-group col-7">
           <select class="custom-select col-12" id="sip-fax-context">
            <option value="">Не используется</option>
           </select>
          </div>
         </div>
         <div class="form-group row">
          <label for="sip-trunk-name" class="col-5 col-form-label">Произвольное звуковое оповещение при блокировке комнаты
          </label>
          <div class="input-group col-7">
           <select class="custom-select col-12" id="sip-fax-context">
            <option value="">Не используется</option>
           </select>
          </div>
         </div>
         <div class="form-group row">
          <label for="sip-trunk-name" class="col-5 col-form-label">Произвольное звуковое оповещение при разблокировке комнаты
          </label>
          <div class="input-group col-7">
           <select class="custom-select col-12" id="sip-fax-context">
            <option value="">Не используется</option>
           </select>
          </div>
         </div>
         <div class="form-group row">
          <label for="sip-trunk-name" class="col-5 col-form-label">Произвольное звуковое оповещение при наборе неверного пункта меню
          </label>
          <div class="input-group col-7">
           <select class="custom-select col-12" id="sip-fax-context">
            <option value="">Не используется</option>
           </select>
          </div>
         </div>
         <div class="form-group row">
          <label for="sip-trunk-name" class="col-5 col-form-label">Произвольное звуковое оповещение при подключении первого ключевого пользователя
          </label>
          <div class="input-group col-7">
           <select class="custom-select col-12" id="sip-fax-context">
            <option value="">Не используется</option>
           </select>
          </div>
         </div>
        </div>
        <div class="col-sm-12 col-md-6 col-lg-4">
         <div class="form-group d-flex justify-content-between">
          <button type="button" class="btn btn-success col-7">Добавить</button>
          <button type="button" class="btn btn-danger col-4">Удалить</button>
         </div>
         <div class="list-group" id='sip-trunks'>
          <button type="button" class="list-group-item list-group-item-action active">Обычная конференц-комната</button>
         </div>
        </div>
       </div>
      </div>
      <div class="tab-pane" id="trunk-h323" role="tabpanel">
       <div class="row">
        <div class="col-sm-12 col-md-6 col-lg-8">
         <div class="form-group row">
          <label for="sip-trunk-name" class="col-5 col-form-label">Наименование профиля
          </label>
          <div class="col-7">
           <input class="form-control" type="text" value="Администратор" id="sip-ext-ip">
          </div>
         </div>
         <div class="form-group row">
          <div class="col">
           <label class="custom-control custom-checkbox">
            <input type="checkbox" class="custom-control-input" id="net-by-the-net">
            <span class="custom-control-indicator"></span>
            <span class="custom-control-description col">Администратор
             <span class="badge badge-pill badge-info" data-toggle="popover" data-placement="top" title="Администратор" data-content="Администратор конференц-комнаты имеет право управления параметрами конференц комнаты - в частности установкой паролей, пинкодов и отключением участников конференции." data-trigger='hover' data-html=true>?</span>
            </span>
           </label>
           <label class="custom-control custom-checkbox">
            <input type="checkbox" class="custom-control-input" id="net-by-the-net">
            <span class="custom-control-indicator"></span>
            <span class="custom-control-description col">Ключевой пользователь
             <span class="badge badge-pill badge-info" data-toggle="popover" data-placement="top" title="Ключевой пользователь" data-content="Имеет право создания закрытых конференц-команат и может подключаться к конференц комнатам за пределами допцустимых окон доступа." data-trigger='hover' data-html=true>?</span> 
            </span>
           </label>
          </div>
         </div>
         <div class="form-group row">
          <div class="col">
           <label class="custom-control custom-checkbox">
            <input type="checkbox" class="custom-control-input" id="net-by-the-net">
            <span class="custom-control-indicator"></span>
            <span class="custom-control-description col">Отключить микрофон при подключении к конференц-комнате</span>
           </label>
          </div>
         </div>
         <div class="form-group row">
          <div class="col">
           <label class="custom-control custom-checkbox">
            <input type="checkbox" class="custom-control-input" id="net-by-the-net">
            <span class="custom-control-indicator"></span>
            <span class="custom-control-description col">Не озвучивать приветствия при входе и выходе пользователей</span>
           </label>
          </div>
         </div>
         <div class="form-group row">
          <div class="col">
           <label class="custom-control custom-checkbox">
            <input type="checkbox" class="custom-control-input" id="net-by-the-net">
            <span class="custom-control-indicator"></span>
            <span class="custom-control-description col">Музыка на удержании при единственном участнике конферец-комнаты</span>
           </label>
          </div>
         </div>
         <div class="form-group row">
          <label for="sip-local-ip" class="col-5 col-form-label">Класс музыки на удержании</label>
          <div class="input-group col-7">
           <select class="custom-select col-12" id="sip-fax-context">
            <option value="default">Default</option>
           </select>
          </div>
         </div>
         <div class="form-group row">
          <div class="col">
           <label class="custom-control custom-checkbox">
            <input type="checkbox" class="custom-control-input" id="net-by-the-net">
            <span class="custom-control-indicator"></span>
            <span class="custom-control-description col">Озвучивать количество пользователей конференции после подключения/span>
           </label>
          </div>
         </div>
         <div class="form-group row">
          <div class="col">
           <label class="custom-control custom-checkbox">
            <input type="checkbox" class="custom-control-input" id="net-by-the-net">
            <span class="custom-control-indicator"></span>
            <span class="custom-control-description col">Озвучивать количество пользователей при их подключении к конференции/span>
           </label>
          </div>
         </div>
         <div class="form-group row">
          <div class="col">
           <label class="custom-control custom-checkbox">
            <input type="checkbox" class="custom-control-input" id="net-by-the-net">
            <span class="custom-control-indicator"></span>
            <span class="custom-control-description col">Только приветствие при пустой конференции/span>
           </label>
          </div>
         </div>
         <div class="form-group row">
          <div class="col">
           <label class="custom-control custom-checkbox">
            <input type="checkbox" class="custom-control-input" id="net-by-the-net">
            <span class="custom-control-indicator"></span>
            <span class="custom-control-description col">Ожидать ключевого пользователя
             <span class="badge badge-pill badge-info" data-toggle="popover" data-placement="top" title="Ожидание ключевого пользователя" data-content="Ожидать пока ключевой пользователь не подключиться к конференц-комнате, произгрывать при этом музыку на ожидании." data-trigger='hover' data-html=true>?</span>
            </span>
           </label>
          </div>
         </div>
         <div class="form-group row">
          <div class="col">
           <label class="custom-control custom-checkbox">
            <input type="checkbox" class="custom-control-input" id="net-by-the-net">
            <span class="custom-control-indicator"></span>
            <span class="custom-control-description col">Выход без ключевого пользователя
             <span class="badge badge-pill badge-info" data-toggle="popover" data-placement="top" title="Выход без ключевого пользователя" data-content="Все пользователи имеющие данный параметр профиля будут выкинуты из конференции когда её покинет последний ключевой пользователь." data-trigger='hover' data-html=true>?</span>
            </span>
           </label>
          </div>
         </div>
         <div class="form-group row">
          <div class="col">
           <label class="custom-control custom-checkbox">
            <input type="checkbox" class="custom-control-input" id="net-by-the-net">
            <span class="custom-control-indicator"></span>
            <span class="custom-control-description col">Отбрасывать тишину
             <span class="badge badge-pill badge-info" data-toggle="popover" data-placement="top" title="Отбрасывать тишину" data-content="Автоматически определяет наличие тишины в трубке и подавляет аудио поток от учатника конференции.<br>Положительно сказывается на производительности сервера и на качетсве связи при большом количестве участников." data-trigger='hover' data-html=true>?</span>
            </span>
           </label>
          </div>
         </div>
         <div class="form-group row">
          <label for="sip-trunk-name" class="col-5 col-form-label">Порог определения разговора (мс)
          </label>
          <div class="col-7">
           <input class="form-control" type="text" value="160" id="sip-ext-ip">
          </div>
         </div>
         <div class="form-group row">
          <label for="sip-trunk-name" class="col-5 col-form-label">Порог определения тигины (мс)
          </label>
          <div class="col-7">
           <input class="form-control" type="text" value="2500" id="sip-ext-ip">
          </div>
         </div>
         <div class="form-group row">
          <div class="col">
           <label class="custom-control custom-checkbox">
            <input type="checkbox" class="custom-control-input" id="net-by-the-net">
            <span class="custom-control-indicator"></span>
            <span class="custom-control-description col">Создавать события определения говорящего участника конференции/span>
           </label>
          </div>
         </div>
         <div class="form-group row">
          <div class="col">
           <label class="custom-control custom-checkbox">
            <input type="checkbox" class="custom-control-input" id="net-by-the-net">
            <span class="custom-control-indicator"></span>
            <span class="custom-control-description col">Включить фильтр подавления фонового шума/span>
           </label>
          </div>
         </div>
         <div class="form-group row">
          <div class="col">
           <label class="custom-control custom-checkbox">
            <input type="checkbox" class="custom-control-input" id="net-by-the-net">
            <span class="custom-control-indicator"></span>
            <span class="custom-control-description col">Использовать буферизацию аудио-потока/span>
           </label>
          </div>
         </div>
         <div class="form-group row">
          <div class="col">
           <label class="custom-control custom-checkbox">
            <input type="checkbox" class="custom-control-input" id="net-by-the-net">
            <span class="custom-control-indicator"></span>
            <span class="custom-control-description col">Анонсировать озвученное имя участникам конференции</span>
           </label>
          </div>
         </div>
         <div class="form-group row">
          <div class="col">
           <label class="custom-control custom-checkbox">
            <input type="checkbox" class="custom-control-input" id="net-by-the-net">
            <span class="custom-control-indicator"></span>
            <span class="custom-control-description col">Передавать DTMF коды напрямую в конференц-комнату</span>
           </label>
          </div>
         </div>
         <div class="form-group row">
          <label for="sip-trunk-name" class="col-5 col-form-label">Таймаут участия в конференции
          </label>
          <div class="col-7">
           <input class="form-control" type="text" value="0" id="sip-ext-ip">
          </div>
         </div>
         <div class="form-group row">
          <label for="sip-trunk-name" class="col-5 col-form-label">Пин-код для подключения
          </label>
          <div class="col-7">
           <input class="form-control" type="password" value="" id="sip-ext-ip">
          </div>
         </div>
         <div class="form-group row">
          <label for="sip-trunk-name" class="col-5 col-form-label">Произвольное звуковое приветствие при подключении
          </label>
          <div class="input-group col-7">
           <select class="custom-select col-12" id="sip-fax-context">
            <option value="">Не используется</option>
           </select>
          </div>
         </div>
        </div>
        <div class="col-sm-12 col-md-6 col-lg-4">
         <div class="form-group d-flex justify-content-between">
          <button type="button" class="btn btn-success col-7">Добавить</button>
          <button type="button" class="btn btn-danger col-4">Удалить</button>
         </div>
         <div class="list-group" id='sip-trunks'>
          <button type="button" class="list-group-item list-group-item-danger">Главный администратор</button>
          <button type="button" class="list-group-item list-group-item-warning active">Администратор</button>
          <button type="button" class="list-group-item list-group-item-success">Менеджер</button>
          <button type="button" class="list-group-item list-group-item-action">Пользователь</button>
         </div>
        </div>
       </div>
      </div>
      <div class="tab-pane" id="trunk-fxo" role="tabpanel">
       <div class="row">
        <div class="col-sm-12 col-md-6 col-lg-8">
         <div class="form-group row">
          <label for="sip-trunk-name" class="col-5 col-form-label">Наименование меню
          </label>
          <div class="col-7">
           <input class="form-control" type="text" value="Меню пользователя" id="sip-ext-ip">
          </div>
         </div>
         <div class="form-group row">
          <label for="sip-local-ip" class="col-12 col-form-label">Пункты меню
           <span class="badge badge-pill badge-info" data-toggle="popover" data-placement="top" title="Пенкты меню" data-content="Укажите последовательнеость DTMF кодов для вызова действий пункта меню" data-trigger='hover' data-html=true>?</span>
          </label>
          <div class="input-group col-12">
           <input class="form-control col-2" type="text" pattern="[*#0-9]{1б}" value="*" id="sip-ext-ip">
           <select class="custom-select col" id="sip-local-ip">
            <option value="playback">Проиграть и выйти</option>
            <option value="playback_and_continue">Проиграть и продолжить</option>
            <option value="toggle_mute">Включить/Выключить микрофон</option>
            <option value="no_op">Ничего не делать</option>
            <option value="decrease_listening_volume">Уменьшить громкость</option>
            <option value="increase_listening_volume">Увеличить громкость</option>
            <option value="reset_listening_volume">Сбросить громкость</option>
            <option value="decrease_talking_volume">Уменьшить громкость микрофона</option>
            <option value="increase_talking_volume">Увеличить громкость микрофона</option>
            <option value="reset_talking_volume">Сбросить громкость микрофона</option>
            <option value="dialplan_exec">Выполнить диалплан</option>
            <option value="leave_conference">Покинуть конференц-комнату</option>
            <option value="set_as_single_video_src">Стать единственным источником видео</option>
            <option value="release_as_single_video_src">Перестать быть единственным источником видео</option>
            <option value="participant_count">Узнать количество участников</option>
            <option value="admin_kick_last">Выкинуть последнего участника</option>
            <option value="admin_toggle_conference_lock">Заблокировать/Разблокировать конференцию</option>
            <option value="admin_toggle_mute_participants">Отключить/Включить микрофоны участников</option>
           </select>
           <span class="input-group-btn">
            <button class="btn btn-secondary">-</button>
           </span>
          </div>
          <label for="sip-local-ip" class="col-12 col-form-label">Новый пункт меню</label>
          <div class="input-group col-12">
           <input class="form-control col-2" type="text" pattern="[*#0-9]{1б}" value="#" id="sip-ext-ip">
           <select class="custom-select col" id="sip-local-ip">
            <option value="playback">Проиграть и выйти</option>
            <option value="playback_and_continue">Проиграть и продолжить</option>
            <option value="toggle_mute">Включить/Выключить микрофон</option>
            <option value="no_op" selected>Ничего не делать</option>
            <option value="decrease_listening_volume">Уменьшить громкость</option>
            <option value="increase_listening_volume">Увеличить громкость</option>
            <option value="reset_listening_volume">Сбросить громкость</option>
            <option value="decrease_talking_volume">Уменьшить громкость микрофона</option>
            <option value="increase_talking_volume">Увеличить громкость микрофона</option>
            <option value="reset_talking_volume">Сбросить громкость микрофона</option>
            <option value="dialplan_exec">Выполнить диалплан</option>
            <option value="leave_conference">Покинуть конференц-комнату</option>
            <option value="set_as_single_video_src">Стать единственным источником видео</option>
            <option value="release_as_single_video_src">Перестать быть единственным источником видео</option>
            <option value="participant_count">Узнать количество участников</option>
            <option value="admin_kick_last">Выкинуть последнего участника</option>
            <option value="admin_toggle_conference_lock">Заблокировать/Разблокировать конференцию</option>
            <option value="admin_toggle_mute_participants">Отключить/Включить микрофоны участников</option>
           </select>
           <span class="input-group-btn">
            <button class="btn btn-secondary">+</button>
           </span>
          </div>
         </div>
        </div>
        <div class="col-sm-12 col-md-6 col-lg-4">
         <div class="form-group d-flex justify-content-between">
          <button type="button" class="btn btn-success col-7">Добавить</button>
          <button type="button" class="btn btn-danger col-4">Удалить</button>
         </div>
         <div class="list-group" id='sip-trunks'>
          <button type="button" class="list-group-item list-group-item-action active">Меню пользователя</button>
          <button type="button" class="list-group-item list-group-item-action">Меню администратора</button>
         </div>
        </div>
       </div>
      </div>
<script>
$(function () {
  $('[data-toggle="tooltip"]').tooltip();
  $('[data-toggle="popover"]').popover();

  inputList('#sip-trunk-codecs');
})
</script>