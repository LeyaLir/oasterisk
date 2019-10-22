all:
	if [ ! -d "js" ]; then mkdir js; fi;
	./js2doxy.pl ../html/js/widgets.js > js/widgets.js
	./js2doxy.pl ../html/js/asterisk.js > js/asterisk.js
	./js2doxy.pl ../html/js/sidebar.js > js/sidebar.js
	doxygen Doxyfile