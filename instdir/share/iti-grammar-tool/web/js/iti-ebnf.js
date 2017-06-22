/* CDT EBNF On-line Grammar Tool javascript support library */

/*** VIEW HISTORY ***/

var v_history= [];
var i_history= 0;
var ActionEnum = {
    SHOW : 0,
    HIDE : 1,
    GO : 2
}

function pushHistory(tokenId, action) {
   v_history[i_history]= {id: tokenId, action: action};
   i_history++;

   console.log("Adding element["+ (i_history-1) +"]: " + tokenId + "(" + action +")");   
}

function popHistory() {
   i_history--;
   var last= v_history[i_history];

   console.log("Removing element["+ (i_history) +"]" + last.id + "(" + last.action +")");
   
   return last;
}

function topHistory() {
   if (i_history == 0)
      return null
   else
      return v_history[i_history-1];
}

/*** HELPER FUNCTIONS ***/

function tab_click(tabId, callback) {
   
   /* Style management */
   $('#navbar a').removeClass('selected');
   $('#tab-' + tabId).addClass('selected');
   
   /* Section contents update */
   var sectionId= '#section-' + tabId;
   $('#contents > div').hide(); /* Hide other sections */
   
   /* If section contains the original message, then loads the full page */
   if ($(sectionId + ":empty").length == 1 ||
       $(sectionId + " #message-" + tabId).length == 1) {
      $(sectionId).load("/page/" + tabId, callback);
   } else {
      $(sectionId).show();
      callback();
   }
} 

function showToken(tokenId, updateHistory) {
   var element= 'div#' + tokenId;
   var parts= tokenId.split('-');   
   var action= ActionEnum.GO;
   
   $('#message-view').remove();
   $('.token-header').removeClass('last-token');

   if ($(element).length == 0) {
      console.log("Loading element " + tokenId);
      $.get ("/request/view/token/" + parts[0] + "/" + parts[1], function (data) {
         $("#section-view").append(data);
         $(element).hide().slideDown();
		 $(element + " .token-header").addClass("last-token");
         $("body").scrollTo( element , {duration: 'slow', offset: -40});
      });
      action= ActionEnum.SHOW;
   } else {
      $(element + " .token-header").addClass("last-token");
      if ($(element + ":hidden").length == 1) {
         var object= $(element).detach();
         object.appendTo("#section-view");
         $(element).slideDown();
         $("body").scrollTo( element , {duration: 'slow', offset: -40});
         action= ActionEnum.SHOW;
      } else {
         $("body").scrollTo( element , {duration: 'slow', offset: -40});
      }
   }
   
   if (updateHistory) {
      pushHistory(tokenId, action);
   }

}

/*** MAIN HANDLERS ***/

$(document).ready(function() {
   /* Tabs event management */
   $('#navbar a').click(function (event) {
      var tabId = this.id.split('-')[1];
      
      tab_click(tabId, function () { $(this).show(); });

      /* Prevent normal link behaviour */
      event.preventDefault();
   });
   
   /* Initial contents */
   $('#contents div').hide();

   /* Default tab is config tab */
   $('#tab-config').click();
});

$(document).ready(function() {
   /* Setup 'Config page' event management */
   $('#section-config form').live('submit', function (event) {
      event.preventDefault();
      var formValues= $(this).serialize();
      $.post('/config/refresh', formValues, function(data) {
         $('#config-info').html(data);
         $('#section-config').removeClass('section');
         $("div.section").html("");
      });
   });

   /* Setup 'Output page' event management */
   $('#section-output form').live('submit', function (event) {
      event.preventDefault();
      var formValues= $(this).serialize();
      $.post('/output/get', formValues);
   });

   $('#section-table a.rulelink').live('click', function (event) {
      var linkId= $(this).attr("href").substr(1);
      event.preventDefault();
      tab_click('view', function () { 
            $(this).show(); 
            showToken(linkId, true);
            });
   });

   $('#section-view svg a.link').live('click', function (event) {
      event.preventDefault();
      var linkId= $(this).attr("xlink:href").substr(1);
      showToken(linkId, true);
   });
   
   $('#section-view a.token-name').live('click', function (event) {
      event.preventDefault();
      var linkId= $(this).attr("href").substr(1);
      showToken(linkId, true);
   });

   $('#section-view a.token-hide').live('click', function (event) {
      event.preventDefault();
      var linkId= $(this).attr("href").substr(1);
      var element= 'div#' + linkId;
      $(element).slideUp();

      pushHistory(linkId, ActionEnum.HIDE);
   });

   //~ $('#section-view a.token-back').live('click', function (event) {
      //~ event.preventDefault();
      //~ if (i_history > 1) {
		//~ i_history--;
		//~ var linkId= v_history[i_history-1].id;
		//~ console.log("Backing to element " + linkId);
		//~ showToken(linkId, false);
	  //~ } // endif 
   //~ });

   $('#section-view a.token-undo').live('click', function (event) {
      event.preventDefault();
      if (i_history > 0) {
         var last= popHistory();
         
         if (last.action == ActionEnum.SHOW) {
            $("div#" + last.id).slideUp();

            var prev= topHistory();
            if (prev != null)
               showToken(prev.id, false);
         } else if (last.action == ActionEnum.HIDE) {
            $("div#" + last.id).slideDown();
      
            last= v_history[i_history-1];
            showToken(last.id, false);         
         } else {
            last= v_history[i_history-1];
            showToken(last.id, false);
         } // endif
	  } // endif 
   });

 });


