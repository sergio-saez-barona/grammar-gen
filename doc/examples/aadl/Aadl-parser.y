// Author: Ismael Ripoll
// Date: 24 June 2013
// Using as input the Annex A1 AADL Syntax of the book:
// Model Based Engineering with AADL: An Introduction to the SAE Arch. Ana. & Des. Lang.


%verbose
%error-verbose
%locations
%debug
 // %glr-parser

%define lr.type ielr


%union {
  long intval;
  double floatval;
  int  id;
  char *strval;
};


%{
#include <stdlib.h>
#include <stdio.h> 
#include <stdarg.h>
#include <string.h>

#include "Aadl-parser.tab.h"
#include "Aadl-include.h"

extern int yylineno; /* from lexer */



void yyerror(const char *s, ...);
void lyyerror(YYLTYPE *t, char *s, ...);


%}

//			%token <strval> AT_INTEGER  
%token <strval> AT_BASED_INTEGER_LITERAL
%token <strval> AT_DECIMAL_INTEGER_LITERAL
%token <strval> AT_DECIMAL_REAL_LITERAL
%token <strval> AT_NUMERAL
%token <strval> AT_STRING  
%token <strval> AT_IDENTIFIER  
%token AT_SCAN_ERROR  

 // AADL typesxs
%token AT_AADLBOOLEAN  
%token AT_AADLINTEGER  
%token AT_AADLREAL  
%token AT_AADLSTRING  


 // SYMBOLS 
//			%token AT_QUOTATION_MARK  
%token AT_SHARP_SIGN  
//			%token AT_UNDERLINE  
%token AT_COMMA  
%token AT_PLUS  
%token AT_MINUS  
%token AT_MULTIPLY  
%token AT_DIVIDE  
%token AT_DOT  
%token AT_COLON  
%token AT_SEMICOLON  
%token AT_LESS_THAN_SIGN  
%token AT_EQUALS_SIGN  
%token AT_GREATER_THAN_SIGN  
%token AT_ASSOCIATION  
%token AT_ADDITIVE_ASSOCIATION  
%token AT_CONNECTION  
  //			%token AT_DELAYED_CONNECTION  
%token AT_INTERVAL  
%token AT_COLON_COLON  
%token AT_LEFT_PARENTHESIS  
%token AT_RIGHT_PARENTHESIS  
%token AT_LEFT_SQUARE_BRACKET  
%token AT_RIGHT_SQUARE_BRACKET  
%token AT_LEFT_CURLY_BRACKET  
%token AT_RIGHT_CURLY_BRACKET  
%token AT_LEFT_STEP_BRACKET  
%token AT_RIGHT_STEP_BRACKET  

 // AADL reserved words
%token AT_BEGIN_ANNEX  
%token AT_END_ANNEX  

%token AT_ABSTRACT  
%token AT_ACCESS  
%token AT_ALL  
%token AT_AND  
%token AT_ANNEX  
%token AT_APPLIES  
%token AT_BINDING  
%token AT_BIDIRECTION_CONNECTION
%token AT_BUS  
%token AT_CALLS  
%token AT_CLASSIFIER  
%token AT_CONNECTIONS  
%token AT_CONSTANT  
%token AT_COMMPUTE
%token AT_DATA  
%token AT_DELTA  
%token AT_DEVICE  
%token AT_END  
%token AT_ENUMERATION  
%token AT_EVENT  
%token AT_EXTENDS  
%token AT_FALSE  
%token AT_TRUE  
%token AT_FEATURE  
%token AT_FEATURES  
%token AT_FLOW  
%token AT_FLOWS  
%token AT_GROUP  
%token AT_IMPLEMENTATION  
%token AT_IN  
%token AT_INHERIT  
%token AT_INITIAL  
%token AT_INVERSE  
%token AT_IS  
%token AT_LIST  
%token AT_MEMORY  
%token AT_MODE  
%token AT_MODES  
%token AT_NONE  
%token AT_NOT  
%token AT_OF  
%token AT_OR  
%token AT_OUT  
%token AT_PACKAGE  
%token AT_PARAMETER  
%token AT_PATH  
%token AT_PORT  
%token AT_PRIVATE  
%token AT_PROCESS  
%token AT_PROCESSOR  
%token AT_PROPERTIES  
%token AT_PROPERTY  
%token AT_PROTOTYPES
%token AT_PROTOTYPE
%token AT_PROVIDES  
%token AT_PUBLIC  
%token AT_RANGE  
%token AT_RECORD
%token AT_REFERENCE  
%token AT_REFINED  
%token AT_REFINES  
%token AT_RENAMES
%token AT_REQUIRES
%token AT_SELF  
%token AT_SET  
%token AT_SINK  
%token AT_SOURCE  
%token AT_SUBCOMPONENTS  
%token AT_SUBPROGRAM  
%token AT_SYSTEM  
%token AT_THREAD  
%token AT_TO  
%token AT_TYPE  
%token AT_UNITS  
       //		 %token <strval> AT_VALUE  
%token AT_VIRTUAL  
%token AT_WITH

%%

aadl_model:  	package_spec 
	| 	property_set 
	|	aadl_model property_set 
	|	aadl_model package_spec 
		;

package_spec: 	AT_PACKAGE package_name {printf("{:package_name:}\n");}
		package__def
		package_properties__opt 
		AT_END package_name AT_SEMICOLON
		;

package__def: 	AT_PUBLIC {printf("{:public:}\n");} package_content  package_private__opt
	|  	AT_PRIVATE package_content 

		;
package_private__opt:
	|	AT_PRIVATE package_content
	;
package_properties__opt:
	|	AT_PROPERTIES property_association__list
	| 	AT_PROPERTIES none_statement
		;


package_name: 	identifier // package_identifier
	|	package_name AT_COLON_COLON identifier
		;

none_statement: AT_NONE AT_SEMICOLON
		;



package_content:
		name_visivility__list class_or__annex_list
		;
name_visivility__list:
	|	name_visivility__list name_visibility
		;
class_or__annex_list:
	|	classifier_declaration
	|	annex_library
		;

classifier_declaration:
		component_type 
	| 	component_implementation 
	| 	feature_group_type
		;

name_visibility:import_declaration
	| 	alias_declaration
		;

import_declaration: AT_WITH package_name_or_set__list AT_SEMICOLON
		;

package_name_or_set__list: package_name //package_name_or__set
	|	package_name_or_set__list AT_COMMA package_name //or set
		;


alias_declaration:
		identifier // package_alias_identifier 
		AT_RENAMES AT_PACKAGE package_name AT_SEMICOLON
	| 	identifier // component_type_alias_identifier 
		AT_RENAMES component_category qualified__identifier // component_type_reference 
		AT_SEMICOLON
	| 	identifier //feature_group_type_alias_identifier 
		AT_RENAMES AT_FEATURE AT_GROUP feature_group_type_reference AT_SEMICOLON
	| 	AT_RENAMES package_name AT_COLON_COLON AT_ALL AT_SEMICOLON
		;

component_category: AT_DATA 
	| 	AT_SUBPROGRAM 
	| 	AT_THREAD 
	| 	AT_THREAD AT_GROUP 
	| 	AT_PROCESS 
	| 	AT_SYSTEM 
	|	AT_ABSTRACT 
	| 	AT_MEMORY 
	| 	AT_PROCESSOR { printf("{:processor:}\n");} 
	| 	AT_BUS 
	| 	AT_DEVICE 
	|	AT_VIRTUAL AT_PROCESSOR 
	| 	AT_VIRTUAL AT_BUS
		;

		// Component interface specification
		// without extends it cannot contain refinements
component_type: component_category identifier // component_type_identifier 
		{printf("{:comp-identifier:}\n");}
		component_type_reference__opt {printf("{:comp-type-identifier:}\n");}
		prototypes__list__opt {printf("{:comp-prototipes:}\n");}
		features__list_opt {printf("{:comp-features:}\n");}
		flows__opt     // Estos son seguramente __list__opt CORREGIR
		modes__opt{printf("{:comp-modes:}\n");}
		properties__opt{printf("{:comp-properties:}\n");}
		annex_subclause__list{printf("{:comp-annesd:}\n");}
		AT_END identifier // component_type_identifier 
		{printf("{:comp-end-identifier:}\n");}
		AT_SEMICOLON
		;

component_type_reference__opt: 
	|	AT_EXTENDS  qualified__identifier  //component_type_reference 
		prototype_bindings__opt
		;
prototypes__list__opt:
	|	AT_PROTOTYPES prototype__list
	|	AT_PROTOTYPES none_statement
		;
prototype__list:
		prototype
	|	prototype__list prototype
		;	
features__list_opt:
	|	AT_FEATURES {printf("{:FEATURES:}\n");} features__list
	|	AT_FEATURES none_statement
		;
features__list:	feature {printf("{:features--list-end:}\n");}
	|	features__list feature {printf("{:features--list:}\n");}
		;
flows__opt:
	|	AT_FLOWS flows__list
	|	AT_FLOWS none_statement
		;
flows__list:	flow_spec
	|	flows__list flow_spec
		;
	
modes__opt: 
	|	AT_MODES modes__1	
	|	AT_REQUIRES AT_MODES modes__2
		;
modes__1:
		mode__list mode_transition__list
	|	none_statement
		;
mode__list: 	mode
	|	mode__list mode
		;
mode_transition__list:
	|	mode_transition__list mode_transition
		;
modes__2: mode__list
	|	none_statement
		;
properties__opt:AT_PROPERTIES component_type_property_association__list
	|	AT_PROPERTIES none_statement
		;
component_type_property_association__list:
		property_association 
	|	component_type_property_association__list property_association 
		;
annex_subclause__list:
	|	annex_subclause__list annex_subclause	 
		;
		//-----------------------------------------------
		// COMPONENT implementation blue print
		// without extends it cannot contain refinements
component_implementation: 
		component_category AT_IMPLEMENTATION identifier // component_type_identifier 
		AT_DOT identifier //component_implementation_identifier
		prototype_bindings__opt
		component_implementation_reference__opt
		component_implementation_prototype__opt
		component_implementation_subcomponents__opt
		component_implementation_calls__opt
		component_implementation_connections__opt
		component_implementation_flows__opt
		component_implementation_modes__opt
		component_implementation_properties__opt
		annex_subclause__list
		AT_END identifier // component_type_identifier 
		AT_DOT identifier //component_implementation_identifier 
		AT_SEMICOLON
		;

component_implementation_reference__opt:
	|	AT_EXTENDS component_implementation_reference prototype_bindings__opt
		;
component_implementation_prototype__opt:
	|	AT_PROPERTIES prototype__list
	|	AT_PROPERTIES none_statement
		;
component_implementation_subcomponents__opt:
	|	AT_SUBCOMPONENTS component_implementation_subcomponent__list
	|	AT_SUBCOMPONENTS none_statement
		;
component_implementation_subcomponent__list: 
		subcomponent
	|	component_implementation_subcomponent__list subcomponent
		;
component_implementation_calls__opt:
	|	AT_CALLS component_implementation_subprogram_call_sequence__list
	|	AT_CALLS none_statement
		;
component_implementation_subprogram_call_sequence__list:
		subprogram_call_sequence
	|	component_implementation_subprogram_call_sequence__list subprogram_call_sequence
		;
component_implementation_connections__opt:
	|	AT_CONNECTIONS connections__list
	|	AT_CONNECTIONS none_statement
		;
connections__list:
		connection
	|	connections__list connection
		;
component_implementation_flows__opt: 
	|	AT_FLOWS component_implementation_flow__list
	|	AT_FLOWS none_statement
		;
component_implementation_flow__list:
		flow_implementation
	|	end_to_end_flow
	|	component_implementation_flow__list flow_implementation
	|	component_implementation_flow__list end_to_end_flow
		;
component_implementation_modes__opt:
	|	AT_MODES comp_mode__1 comp_mode__2
	|	AT_MODES  none_statement
		;
comp_mode__1:	mode
	|	comp_mode__1 	mode
		;
comp_mode__2:
	|	mode_transition
	|	comp_mode__2	mode_transition
		;
component_implementation_properties__opt:
	|	AT_PROPERTIES comp_prop_assoc_list
	|	AT_PROPERTIES none_statement
		;
comp_prop_assoc_list:
		property_association
	|	contained_property_association
	|	comp_prop_assoc_list property_association
	|	comp_prop_assoc_list	 contained_property_association
		;

		// Component classifier references
classifier__reference:
		qualified__identifier 
	|	qualified__identifier   AT_DOT identifier 
		;
classifier__reference__opt:
		/* EMPTY */
		classifier__reference
	;
component_implementation_reference: 
		qualified__identifier   AT_DOT identifier //component_implementation_identifier
		;
classifier_reference__opt__prototype_bindings__opt:
		/* EMPTY */
	|	classifier__reference	
	|	classifier__reference	 prototype_bindings 
		;

		// ---------------------------------------------------
		// SUBCOMPONENT instance in a component implementation
		// ---------------------------------------------------
subcomponent: identifier // subcomponent_identifier 
		AT_COLON refined__opt component_category
		classifier_reference__opt__prototype_bindings__opt
		subcomponent_array_dimensions__opt
		subcomponent_property_association__list__opt
		in_modes__opt
		AT_SEMICOLON
		;
refined__opt: /* EMPTY */
	|	AT_REFINES AT_TO
		;

subcomponent_array_dimensions__opt:
		/* EMPTY */
	|	array_dimensions	array_element_implementation_list 
		;
subcomponent_property_association__list__opt:
	|	AT_LEFT_CURLY_BRACKET subcomponent_property_association__list AT_RIGHT_CURLY_BRACKET
		;
subcomponent_property_association__list:		
	|	subcomponent_or_contained_property_association
	|	subcomponent_property_association__list subcomponent_or_contained_property_association		
		;
subcomponent_or_contained_property_association:
		property_association  // subcomponent_property_association 
	|	contained_property_association 
		;

array_dimensions:
		array_dimension
	|	array_dimensions  array_dimension 
		;

array_dimension:AT_LEFT_SQUARE_BRACKET  numeral AT_RIGHT_SQUARE_BRACKET
	| 	AT_LEFT_SQUARE_BRACKET  identifier AT_RIGHT_SQUARE_BRACKET// property_constant_identifier | property_identifier
		;
array_element_implementation_list: /* EMPTY */
	|	AT_LEFT_PARENTHESIS 
		component_implementation_reference__list
		AT_RIGHT_PARENTHESIS
		;
component_implementation_reference__list:
		component_implementation_reference prototype_bindings__opt
	|	component_implementation_reference__list AT_COMMA component_implementation_reference prototype_bindings__opt
		;
prototype_bindings__opt:
		/* EMPTY */
	|	prototype_bindings
		;


		// array selection used in contained property associations
array_selection_identifier:
		identifier bracket_numeral__list
		;
bracket_numeral__list:
		AT_LEFT_SQUARE_BRACKET numeral_or_range__opt AT_RIGHT_SQUARE_BRACKET
	|	bracket_numeral__list AT_LEFT_SQUARE_BRACKET numeral_or_range__opt AT_RIGHT_SQUARE_BRACKET
		;	
numeral_or_range__opt:
		numeral
	|	numeral AT_COLON_COLON numeral
;

		// Component interaction points
feature:        abstract_feature 
	| 	port 
	| 	data_access 
	| 	bus_access 
	|	subprogram_access 
	| 	subprogram_group_access 
	|	parameter 
	| 	feature_group
		;

		// Abstract feature can be refined into port,parameter, access,
		// and feature group features
		// Done by port/parameter/access/feature group refinement
		// referring to the abstract feature
abstract_feature: identifier //abstract_feature_identifier  
		{printf("{:abstract_feature_identifier:}\n");}  
		AT_COLON refined__opt
		in_or__out AT_FEATURE feature_prototype_identifier__opt 
		array_dimension__opt
		property_association__list__opt // feature_property_association
		AT_SEMICOLON
		;
in_or__out:
		AT_IN
	|	AT_OUT
		;
feature_prototype_identifier__opt:
	|	identifier //feature_prototype_identifier
		;	
array_dimension__opt:
	|	array_dimension
		;	
		// Interaction point for directional flow of data, events, and messages
port: identifier // port_identifier 
		{printf("{:port_identifier:}\n");}  
		AT_COLON refined__opt in_out__inout
		AT_LEFT_PARENTHESIS port_data_event__opt AT_RIGHT_PARENTHESIS 
		array_dimension__opt
		property_association__list__opt  //port_property_association
		AT_SEMICOLON
		;
in_out__inout:
		AT_IN
	|	AT_OUT
	|	AT_IN AT_OUT
		;

port_data_event__opt:
		AT_DATA AT_PORT classifier__reference__opt // data_classifier_reference data_prototype_identifier 
	|	AT_EVENT AT_PORT
	|	AT_EVENT AT_DATA AT_PORT classifier__reference__opt  //  data_classifier_reference data_prototype_identifier 
		;
		// Shared data access interaction point
data_access: 	identifier  {printf("{:data_access_identifier:}\n");}  // data_access_identifier
		AT_COLON refined__opt
		provides_or__requires AT_DATA AT_ACCESS
		classifier__reference__opt
		array_dimension__opt
		property_association__list__opt 
		AT_SEMICOLON
		;
provides_or__requires:
		AT_PROVIDES
	|	AT_REQUIRES
		;

		// Bus access interaction point
bus_access: identifier {printf("{:bus_access_identifier:}\n");}  
		AT_COLON refined__opt provides_or__requires AT_BUS AT_ACCESS
		classifier__reference__opt//bus_component_classifier_reference |bus_prototype_identifier 
		array_dimension__opt
		property_association__list__opt 
		AT_SEMICOLON
		;

		// Callable subprogram interaction point
subprogram_access: identifier  // subprogram_access_identifier 
		{printf("{:subprogram_access_identifier:}\n");}
		AT_COLON refined__opt provides_or__requires AT_SUBPROGRAM AT_ACCESS
		classifier__reference__opt // subprogram_component_classifier_reference  subprogram_prototype_identifier 
		array_dimension__opt
		property_association__list__opt
		AT_SEMICOLON
		;

		// Subprogram library access interaction point
subprogram_group_access: identifier {printf("{:data_access_identifier:}\n");} // data_access_identifier
		AT_COLON  refined__opt provides_or__requires AT_SUBPROGRAM AT_GROUP AT_ACCESS
		classifier__reference__opt  // subprogram_group_component_classifier_reference subprogram_group_prototype_identifier 
		array_dimension__opt
		property_association__list__opt
		AT_SEMICOLON
		;

		// Subprogram parameter
parameter: 	identifier // parameter_identifier 
		{printf("{:parameter_identifier:}\n");}  
		AT_COLON refined__opt in_out__inout  
		AT_PARAMETER 
		classifier__reference__opt //data_classifier_reference_or__identifier__opt
		property_association__list__opt
		AT_SEMICOLON
		;

		// collection of features as one interaction point
feature_group:	identifier //feature_group_identifier   
		{printf("{:feature_group_identifier:}\n");}  
		AT_COLON refined__opt in_or__out AT_FEATURE AT_GROUP feature_group_type_reference_or_indetifier
	       	array_dimension__opt
		property_association__list__opt 
		AT_SEMICOLON
		;

inverse_of__opt:
	|	AT_INVERSE AT_OF
		;
feature_group_type_reference_or_indetifier:
	|	inverse_of__opt qualified__identifier
	//			|feature_group_type_reference. The previos expression includes this one
		;

feature_group_type_reference:
		qualified__identifier // [ package_name :: ] feature_group_type_identifier
		;
		// type specification of a collection of features
feature_group_type: AT_FEATURE AT_GROUP identifier // feature_group_type_identifier 
		feature_group_type_extends__opt
		feature_group_type__opt
		feature_group_type_features__opt
		feature_group_type_inverse__opt
		feature_group_type_property_association__list__opt
		annex_subclause__list
		AT_END identifier // feature_group_type_identifier 
		AT_SEMICOLON
		;
feature_group_type_extends__opt:
		AT_EXTENDS feature_group_type_reference
	;
feature_group_type__opt:
	|	AT_PROTOTYPE prototype__list
	|	AT_PROTOTYPE AT_NONE
		;
feature_group_type_features__opt:
		AT_FEATURES feature_group_type_features__list
		;
feature_group_type_features__list:
		feature
	|	feature_group_type_features__list feature
	;

feature_group_type_inverse__opt:
	|	AT_INVERSE AT_OF feature_group_type_reference 
		;
feature_group_type_property_association__list__opt:
	| 	AT_PROPERTIES property_association__list //feature_group_property_association 
	|	AT_PROPERTIES AT_NONE
		;

		// Connections between features
connection: abstract_feature_connection 
	| 	port_connection 
	| 	parameter_connection 
	| 	access_connection  // BUG not defined in the A1 annex !?!
	|	feature_group_connection
		;

abstract_feature_connection: 
		identifier // abstract_feature_connection_identifier 
		AT_COLON feature_or__refined
		property_association__list__opt //abstract_feature_connection_property_association 
		in_modes_and_transitions__opt 
		AT_SEMICOLON
		;
feature_or__refined:
		AT_FEATURE feature_connection_reference feature__connector feature_connection_reference
	|	AT_REFINED AT_TO AT_FEATURE 
		;

feature__connector:
		AT_CONNECTION
	|	AT_BIDIRECTION_CONNECTION
		;
in_modes_and_transitions__opt:
	|	in_modes_and_transitions
		;
feature_connection_reference:
		//		 feature in the component type
		identifier //component_type_feature_identifier 
		//	 feature in a feature group of the component type
	|	identifier AT_DOT identifier  //feature_identifier 
		;
port_connection:identifier // port_connection_identifier
		AT_COLON 
		port_connection_reference_or__refined
		property_association__list__opt // port_connection_property_association 
		in_modes_and_transitions__opt
		AT_SEMICOLON
		;
port_connection_reference_or__refined: 
		AT_PORT identifier // source_port_reference  
		feature__connector port_connection_reference
	|	AT_REFINED AT_TO AT_PORT
		;

port_connection_reference:
		//		 port in the component type
		identifier // port_identifier 
		//               port in a subcomponent
	|	identifier AT_DOT identifier // many possible matches
	|	AT_PROCESSOR AT_DOT identifier // processor_port_identifier 
		//		 component itself as event or event data source
	|	AT_SELF AT_DOT identifier //event_or_event_data_source_identifier
		;

parameter_connection: 
		identifier // parameter_connection_identifier 
		AT_COLON parameter_or__refined
		property_association__list__opt
		in_modes_and_transitions__opt
		AT_SEMICOLON
		;
parameter_or__refined:
		AT_PARAMETER parameter_connection_reference AT_ASSOCIATION parameter_connection_reference
	|	AT_REFINED AT_TO AT_PARAMETER 
		;

parameter_connection_reference:
		// parameter in the thread or subprogram type or
		// an element of that parameter’s data
		identifier  // parameter_identifier | port_identifier 
	|	identifier AT_DOT identifier //data_subcomponent_identifier 
		;

		// 9.4 Access Connections
access_connection:
		bus_data_sub_grp__sub
		AT_ACCESS
		access_connection_reference
		feature__connector
		identifier // source_access_reference 
	;

access_connection_reference:
		// requires or provides access feature in the component type
		identifier // requires_access_identifier 
	|	identifier AT_DOT identifier 
	|	AT_PROCESSOR AT_DOT identifier // provides_subprogram_access_identifier
		;		

feature_group_connection:
		identifier // feature_group_connection_identifier 
		AT_SEMICOLON feature_group_connection_identifieror_refined
		property_association__list__opt
		in_modes_and_transitions__opt
		AT_SEMICOLON
		;
feature_group_connection_identifieror_refined:
		AT_FEATURE AT_GROUP feature_group_connection_reference AT_BIDIRECTION_CONNECTION feature_group_connection_reference
	|	AT_REFINED AT_TO AT_FEATURE AT_GROUP
		;


feature_group_connection_reference:
		// feature group in the component type
		identifier //feature_group_identifier 
		// feature group in a subcomponent
	|	identifier AT_DOT identifier //feature_group_identifier 
		;

subprogram_call_sequence: identifier //call_sequence_identifier 
		AT_COLON 
		AT_LEFT_CURLY_BRACKET  subprogram_call__list  AT_RIGHT_CURLY_BRACKET
		property_association__list__opt
		in_modes__opt
		AT_SEMICOLON
		;
subprogram_call__list:
		subprogram_call
	|	subprogram_call__list subprogram_call
		;
in_modes__opt:
	|	in_modes
		;

subprogram_call:identifier //subprogram_call_identifier 
		AT_SEMICOLON AT_SUBPROGRAM called_subprogram
		property_association__list__opt
		AT_SEMICOLON
		;


called_subprogram:
		// identification by classifier
		classifier__reference // subprogram_component_classifier_reference 
	|	identifier AT_DOT identifier // data_provides_subprogram_access_identifier 
	|	AT_PROCESSOR AT_DOT identifier // provides_subprogram_access_identifier 
		// identification by subprogram instance
		;

		// flow specifications from input to output
		// flow specification refinements must have
		// a property association or an in modes
flow_spec: 	flow_source_spec 
	| 	flow_sink_spec 
	| 	flow_path_spec
		;

flow_source_spec: identifier // flow_identifier 
		AT_COLON flow_source_or__refined
		property_association__list__opt
		in_modes_and_transitions__opt
		AT_SEMICOLON
		;
flow_source_or__refined:
		AT_FLOW AT_SOURCE identifier // out_flow_feature_identifier
	|	AT_REFINED AT_TO AT_FLOW AT_SOURCE 
		;
property_association__list__opt:
	|	AT_LEFT_CURLY_BRACKET property_association__list AT_RIGHT_CURLY_BRACKET
		;
property_association__list:
		property_association
	|	property_association__list property_association
		;
		


flow_sink_spec: identifier // flow_identifier 
		AT_COLON flow_sink_or_refined
		property_association__list__opt
		in_modes_and_transitions__opt
		AT_SEMICOLON
		;
flow_sink_or_refined:
		AT_FLOW AT_SINK identifier // in_flow_feature_identifier
	| 	AT_REFINED AT_TO AT_FLOW AT_SINK
		;

flow_path_spec: identifier // flow_identifier 
		AT_COLON flow_path_or__refined
		property_association__list__opt
		in_modes_and_transitions__opt 
		AT_SEMICOLON
		;
flow_path_or__refined:
		AT_FLOW AT_PATH identifier // in_flow_feature_identifier 
		AT_CONNECTION identifier // out_flow_feature_identifier 
	| 	AT_REFINED AT_TO AT_FLOW AT_PATH 
		;



flow_feature_identifier:
		identifier // feature_identifier 
	|	identifier //feature_group_identifier 
		AT_DOT identifier // feature_identifier 
		;

		// realization of a flow specification in the component implementation
		// flow implementations cannot be refined

flow_implementation: flow_source_or_sink_or__path
		property_association__list__opt
		in_modes_and_transitions__opt 
		AT_SEMICOLON
		;
flow_source_or_sink_or__path:
		flow_source_implementation 
	| 	flow_sink_implementation 
	|	flow_path_implementation
		;


flow_source_implementation:
		identifier // flow_identifier 
		AT_COLON AT_FLOW AT_SOURCE
		flow_source_connection__list identifier //out_flow_feature_identifier
		;
flow_source_connection__list:
	|	flow_source_connection__list subcomponent_flow_reference 
		AT_CONNECTION identifier // connection_identifier 
		AT_CONNECTION
		;

flow_sink_implementation:
		identifier // flow_identifier 
		AT_COLON AT_FLOW AT_SINK flow_feature_identifier
		flow_sink_connection__list
		;
flow_sink_connection__list:
	|	flow_sink_connection__list AT_CONNECTION  
		identifier // connection_identifier 
		AT_CONNECTION subcomponent_flow_reference 
	;

flow_path_implementation:
		identifier // flow_identifier 
		AT_COLON AT_FLOW AT_PATH 
		identifier // in_flow_feature_identifier
		low_path_connection__list__opt
		identifier // out_flow_feature_identifier
		;
low_path_connection__list__opt:
	|	low_path_connection__list AT_CONNECTION identifier // connection_identifier
	;
low_path_connection__list:
		AT_CONNECTION identifier // connection_identifier 
		AT_CONNECTION 
		identifier // subcomponent_flow_identifier
	|	low_path_connection__list AT_CONNECTION identifier // connection_identifier 
		AT_CONNECTION identifier //subcomponent_flow_identifier
		;
// flow through subcomponents and through data components

subcomponent_flow_reference: 
		identifier AT_DOT identifier // flow_spec_identifier 
	|	identifier //data_subcomponent_identifier 
		;

		// end-to-end flows (etef) can be composed of
		// other end-to-end flows and subcomponent flows
end_to_end_flow:identifier //end_to_end_flow_identifier 
		AT_COLON end_to_end_flow_or__refined
		end_to_end_flow_or__refined
		property_association__list__opt
		in_modes_and_transitions__opt
		AT_SEMICOLON
		;
end_to_end_flow_or__refined:
		connection_to_flow_path__connector
	|	AT_REFINED AT_TO AT_END AT_TO AT_END AT_FLOW
		;
connection_to_flow_path__connector:
		AT_END AT_TO AT_END AT_FLOW  identifier //flow_path_subcomponent_flow_or_etef_reference 
		connection_to_flow_path__connector__middle
		AT_CONNECTION identifier // connection_identifier
		AT_CONNECTION subcomponent_flow_or_etef_reference
		;
connection_to_flow_path__connector__middle:
	|	connection_to_flow_path__connector__middle 
		AT_CONNECTION  identifier // connection_identifier
		AT_CONNECTION subcomponent_flow_or_etef_reference
		;

subcomponent_flow_or_etef_reference:
	| 	identifier // end_to_end_flow_identifier
		;

// modes and mode transitions
mode: 		identifier // mode_identifier 
		AT_COLON  initial__opt AT_MODE 
		property_association__list__opt // TO BE CORRECT: mode_property_assocation 
		AT_SEMICOLON
		;
initial__opt:
	|	AT_INITIAL
		;

mode_transition: mode_identifier__opt identifier // source_mode_identifier
		AT_LEFT_STEP_BRACKET  mode_transition_trigger__list AT_RIGHT_STEP_BRACKET 
		identifier // destination_mode_identifier
		property_association__list__opt //  mode_transition_property_assocation
		AT_SEMICOLON
		;
mode_transition_trigger__list:
		mode_transition_trigger 
	|	mode_transition_trigger__list mode_transition_trigger 
		;
mode_identifier__opt:
	|	AT_COLON identifier // mode_identifier
		;

mode_transition_trigger:
		identifier //port_identifier 
	| 	identifier //subcomponent_identifier 
		AT_DOT identifier // port_identifier 
	|	AT_SELF AT_DOT identifier //event_source_identifier 
	| 	AT_PROCESSOR AT_DOT identifier //port_identifier
		;



// mode-specific subcomponents, connections, flows, annexes
in_modes: 	AT_IN AT_MODES AT_LEFT_PARENTHESIS mode_name__list
		AT_RIGHT_PARENTHESIS
		;
mode_name__list:
		mode_name
	|	mode_name__list AT_COMMA mode_name
		;
mode_name:	
		identifier
	|	identifier AT_ASSOCIATION identifier
		;

in_modes_and_transitions: 
		AT_IN AT_MODES AT_LEFT_PARENTHESIS  mode_or_transition__list AT_RIGHT_PARENTHESIS
		;
mode_or_transition__list: mode_or_transition
	|	mode_or_transition__list AT_COMMA mode_or_transition
		;

mode_or_transition: identifier // mode_identifier  | mode_transition_identifier
		;

		// optionally map mode identifier to a subcomponent mode identifier
mode_name: 	identifier //local_mode_identifier 
	|	identifier //local_mode_identifier 
		AT_ASSOCIATION identifier // subcomponent_mode_identifier 
		;

		// sublanguage annotation
annex_subclause: AT_ANNEX annex_identifier
		annex_specific_language_constructs_or__none
		in_modes__opt 
		AT_SEMICOLON
		;
annex_specific_language_constructs_or__none:
		AT_BEGIN_ANNEX annex_specific_language_constructs  AT_END_ANNEX
	|	AT_NONE
		;

annex_library: AT_ANNEX annex_identifier
		annex_specific_reusable_constructs_or_none
		in_modes__opt
		AT_SEMICOLON
		;
annex_specific_reusable_constructs_or_none:
		AT_BEGIN_ANNEX annex_specific_reusable_constructs  AT_END_ANNEX
	|	AT_NONE
		;

		// parameterization of component types and implementations
prototype: 	identifier //prototype_identifier
		AT_COLON refined__opt
		component_or_feature_or_fea__proto
		property_association__list__opt // TO BE CORRECT prototype_property_association
		AT_SEMICOLON
		;
component_or_feature_or_fea__proto:
		component_prototype 
	| 	feature_group_type_prototype
	| 	feature_prototype
	;


component_prototype:
		component_category  classifier__reference__opt  
		square_brackes__opt
		;


square_brackes__opt:
	|	AT_LEFT_SQUARE_BRACKET AT_RIGHT_SQUARE_BRACKET
		;

feature_group_type_prototype:
		AT_FEATURE AT_GROUP
	|	AT_FEATURE AT_GROUP  feature_group_type_reference 
		;

feature_prototype:
		in_or__out AT_FEATURE 
	|	in_or__out AT_FEATURE  classifier__reference__opt //component_classifier_reference 
		;


prototype_bindings:
		AT_LEFT_PARENTHESIS prototype_bindings__list AT_RIGHT_PARENTHESIS
		;

prototype_bindings__list:
		prototype_binding 
	|	prototype_bindings AT_COMMA prototype_binding
		;

prototype_binding:
		identifier // prototype_identifier
		AT_ASSOCIATION
		component_actual_or_list_or__group
		;
component_actual_or_list_or__group:
		component_prototype_actual
	| 	component_prototype_actual_list
	| 	feature_group_type_prototype_actual
	| 	feature_prototype_actual 
		;

component_prototype_actual:
		component_category
		component_or__prototype
;
component_or__prototype:
		qualified__identifier //component_classifier_reference 
		AT_LEFT_SQUARE_BRACKET  prototype_bindings__opt AT_RIGHT_SQUARE_BRACKET
	| 	identifier // prototype_identifier 
		;

component_prototype_actual_list:
		AT_LEFT_PARENTHESIS component_prototype_actual_list__list AT_RIGHT_PARENTHESIS
		;
component_prototype_actual_list__list:
		component_prototype_actual
	|	component_prototype_actual_list__list AT_COMMA component_prototype_actual		
	;


feature_group_type_prototype_actual:
		AT_FEATURE AT_GROUP feature_group_type_reference  prototype_bindings__opt // TO BE CORRECT: prototype_binding
	|	AT_FEATURE AT_GROUP identifier // feature_group_type_prototype_identifier
		;

feature_prototype_actual:
		in_or__out event_or_data_or_ev__data    classifier__reference__opt
	|	requires_or__provides	bus_data_sub_grp__sub classifier__reference__opt
	|	in_or__out AT_FEATURE identifier //feature_prototype_identifier 
		;

event_or_data_or_ev__data:
		AT_EVENT 
	| 	AT_DATA 
	| 	AT_EVENT AT_DATA
		;
requires_or__provides:
		AT_REQUIRES 
	| 	AT_PROVIDES 
		;
bus_data_sub_grp__sub:
		AT_BUS 
	| 	AT_DATA 
	| 	AT_SUBPROGRAM AT_GROUP 
	| 	AT_SUBPROGRAM
		;

		// Assigning property values
property_association:
		qualified__identifier // [ property_set_identifier :: ] property_name_identifier
		association_or__additive constant__opt assignment 
		in_binding__opt
		AT_SEMICOLON
		;
association_or__additive:
		AT_ADDITIVE_ASSOCIATION
	|	AT_ASSOCIATION
		;
constant__opt:
	|	AT_CONSTANT
		;
in_binding__opt:
	|	in_binding
		;



contained_property_association:
		qualified__identifier // property_name_identifier
	        association_or__additive constant__opt assignment
		AT_APPLIES AT_TO contained_model_path_element_identifier__list
		in_binding__opt
		AT_SEMICOLON
		;
contained_model_path_element_identifier__list:
		identifier // contained_model_path_element_identifier
	|	contained_model_path_element_identifier__list AT_DOT 
		identifier // contained_model_path_element_identifier
		;
		
		// path to model element to which property association applies.
		// Any named model element can be part of path
contained_model_element_path:
		contained_model_element__list annex_path__opt
	| 	annex_path
		;

annex_path__opt:
	|	annex_path	
	;
contained_model_element__list:
		contained_model_element
	|	contained_model_element__list AT_DOT contained_model_element
;

contained_model_element:
		identifier // named_element_identifier
	| 	array_selection_identifier //named_element_array_selection_identifier
		;

		// path leading to model elements in an annex subclause
annex_path:
		AT_ANNEX annex_identifier AT_BEGIN_ANNEX  annex_specific_path AT_END_ANNEX
		// annex annex_identifier {** <annex specific path> **} ---- Creo que esta es la sintaxis!?!
		;

		// deployment binding specific property values
		// (e.g., processor type specific execution time).
		// Platform components are processor, bus, memory.
in_binding:
		AT_IN AT_BINDING 
		AT_LEFT_PARENTHESIS platform_component_classifier_reference__list AT_RIGHT_PARENTHESIS
		;

platform_component_classifier_reference__list:
		classifier__reference // platform_component_classifier_reference
	|	platform_component_classifier_reference__list AT_COMMA 	classifier__reference // platform_component_classifier_reference
		;

		// values(s) to be assigned
assignment:	property_value 
	| 	modal_property_value
		;

modal_property_value:
		AT_LEFT_PARENTHESIS 
		property_value_in_modes__list
		AT_RIGHT_PARENTHESIS
		;
property_value_in_modes__list:
		property_value in_modes 
	|	property_value_in_modes__list AT_COMMA property_value in_modes
	;

property_value:	property_expression
	|	AT_LEFT_PARENTHESIS property_value_list AT_RIGHT_PARENTHESIS
	;
		// If the property expects a list then a single value
		// must be enclosed in “()”

property_value_list:
		property_value
	|	property_value_list AT_COMMA property_value
	;
property_expression:
		boolean_term__pure
	|	real_term
	|	integer_term
	|	string_term
	|	real_range_term
	| 	integer_range_term 
	|	qualified__identifier// property_term |enumeration_term 
	| 	component_classifier_term 
	| 	reference_term 
	|	record_term 
	| 	computed_term
	;

boolean_term__pure:	boolean_value
//			|	qualified__identifier // boolean_property_constant_term
	|	AT_NOT boolean_term__pure
	|       boolean_term__pure AT_AND boolean_term__pure
	|	boolean_term__pure AT_OR boolean_term__pure 
	|	AT_LEFT_PARENTHESIS boolean_term__pure AT_RIGHT_PARENTHESIS
	;
boolean_value: 	AT_TRUE 
	| 	AT_FALSE
		;

real_term: 	signed_aadlreal_or_constant 
		;

integer_term: 	signed_aadlinteger_or_constant
		;

string_term: 	string_literal // | property_constant_term // string_property_constant_term
		;



integer_range_term:
		integer_term AT_INTERVAL integer_term  delta__integer_term 
	//		qualified__identifier // integer_range_property_constant_term.. Only used in property_expression
		;
delta__integer_term:
	|	AT_DELTA integer_term
		;

real_range_term:real_term AT_INTERVAL real_term  delta__real_term  
	//	|	qualified__identifier //real_range_property_constant_term.. Only used in property_expression
		;

delta__real_term:
	|	AT_DELTA real_term
	;

qualified__identifier:  // A identifier that can be qualified
		identifier AT_COLON_COLON identifier 	 
	|	identifier
	;


component_classifier_term: AT_CLASSIFIER 
		AT_LEFT_PARENTHESIS classifier__reference //component_classifier_reference 
		AT_RIGHT_PARENTHESIS
		;

reference_term: AT_REFERENCE AT_LEFT_PARENTHESIS contained_model_element_path AT_RIGHT_PARENTHESIS
		;

record_term:
	|	record_term identifier // record_field_identifier 
		AT_ASSOCIATION  property_value AT_SEMICOLON
		;

computed_term:	AT_COMMPUTE AT_LEFT_PARENTHESIS identifier //function_identifier 
		AT_RIGHT_PARENTHESIS
		;

		// Defining new properties

property_set: 	AT_PROPERTY AT_SET identifier // property_set_identifier 
		AT_IS
		import_declaration__list
		prop__type_def_const_definition
		AT_END identifier // property_set_identifier  
		AT_SEMICOLON
		;
prop__type_def_const_definition:
		property_type_definition
	|	property_definition
	|	property_constant
	;
import_declaration__list:
	|	import_declaration__list import_declaration
		;

		// property type is defined in terms of a base type,
		// inline type constructor , or type reference
property_type_definition:
		identifier // property_type_identifier 
		AT_COLON AT_TYPE  basic_property_type
	|	property_type_constructor 
		;

		// built-in basic types and type constructors
basic_property_type:
		AT_AADLBOOLEAN 
	| 	AT_AADLSTRING 
	| 	AT_AADLREAL 
	| 	AT_AADLINTEGER
		;

property_type_constructor:
		enumeration_type 
	| 	units_type 
	| 	number_type 
	| 	range_type
	| 	classifier_type 
	| 	reference_type
	|	record_type           // BUG does not appear in A1 But in the cheat sheet
		;

enumeration_type: AT_ENUMERATION AT_LEFT_PARENTHESIS 
		enumeration_literal_identifier__list AT_RIGHT_PARENTHESIS
		;

enumeration_literal_identifier__list:
		identifier //enumeration_literal_identifier 
	|	enumeration_literal_identifier__list AT_COMMA identifier //
		identifier //enumeration_literal_identifier 
		;

units_type: 	AT_UNITS AT_LEFT_PARENTHESIS  
		identifier // unit_identifier 
		unit_identifier__list 
		AT_RIGHT_PARENTHESIS
		;
unit_identifier__list:
	|	unit_identifier__list AT_COMMA 
		identifier // unit_identifier  
		AT_ASSOCIATION 
		identifier AT_MULTIPLY // unit_identifier
		numeric_literal 
		;
number_type:
		AT_AADLREAL AT_UNITS units_designator 
	| 	AT_AADLREAL real_range 
	|       AT_AADLREAL real_range AT_UNITS units_designator 
	|	AT_AADLINTEGER AT_UNITS units_designator 
	|	AT_AADLINTEGER integer_range 
	| 	AT_AADLINTEGER integer_range AT_UNITS units_designator
		;

units_designator:
		qualified__identifier // units_property_type_reference 
	| 	unit_identifier__list
		;

		// integer and real ranges

real_range:     signed_aadlreal_or_constant AT_INTERVAL signed_aadlreal_or_constant
		;

integer_range:
		signed_aadlreal_or_constant AT_INTERVAL  signed_aadlreal_or_constant
		;
		// ON THE SCANNER ------------------------------------


numeral:
		AT_NUMERAL
	;
numeric_literal:
		integer_literal
	|	real_literal
		;
real_literal:	decimal_real_literal
		;
decimal_real_literal:
		AT_DECIMAL_REAL_LITERAL
		;
integer_literal:
		decimal_integer_literal 
	| 	based_integer_literal
	;
based_integer_literal:
		AT_BASED_INTEGER_LITERAL
	;
decimal_integer_literal:
		AT_DECIMAL_INTEGER_LITERAL	
	;
signed_aadlreal_or_constant:
		plus_or__minus integer_literal unit_identifier__opt
//			|	plus_or__minus qualified__identifier //real_property_constant_term
		;

signed_aadlinteger_or_constant:
		plus_or__minus real_literal unit_identifier__opt
//			| 	plus_or__minus qualified__identifier  // integer_property_constant_term
		;
string_literal:	
		AT_STRING
	;
plus_or__minus:	
		AT_PLUS
	|	AT_MINUS
	;
unit_identifier__opt:
	|	identifier // unit_identifier	
	;
range_type:	AT_RANGE AT_OF AT_AADLREAL 
	| 	AT_RANGE AT_OF AT_AADLINTEGER 
	|       AT_RANGE AT_OF qualified__identifier // number_property_type_reference
		;

classifier_type: AT_CLASSIFIER classifier_category_reference__list
		;

classifier_category_reference__list:  
		classifier_category_reference
	|	classifier_category_reference__list AT_COMMA classifier_category_reference
		;

		// any Meta model element that is a subclass of classifier
classifier_category_reference:
		AT_BEGIN_ANNEX annex_identifier AT_END_ANNEX 
		identifier //meta_model_class_identifier
	|	identifier //meta_model_class_identifier
		;

reference_type: AT_REFERENCE 
	| 	AT_REFERENCE AT_LEFT_PARENTHESIS named_element_meta_model_identifier__list AT_RIGHT_PARENTHESIS
		;

named_element_meta_model_identifier__list:
		identifier // named_element_meta_model_identifier
	|	named_element_meta_model_identifier__list identifier // named_element_meta_model_identifier	
		;

record_type: AT_RECORD AT_LEFT_PARENTHESIS field_identifier__list AT_RIGHT_PARENTHESIS
		;

field_identifier__list:
		field_identifier__dec
	|	field_identifier__list	field_identifier__dec
		;

		// This definiction may be wrong.. see the Appendix
field_identifier__dec: identifier //field_identifier 
		AT_COLON AT_LIST AT_OF qualified__identifier //property_type_reference 
		AT_SEMICOLON
		;
		
		// all properties other than predeclared properties
		// must be qualified by their property set


property_type_designator:
		basic_property_type 
	| 	property_type_constructor
	| 	qualified__identifier // property_type_reference
		;

		// new user defined property
property_definition:
		identifier // property_identifier 
		AT_COLON inherit__ single_multi__property
		AT_APPLIES AT_TO  AT_LEFT_PARENTHESIS prop__desc  AT_RIGHT_PARENTHESIS AT_SEMICOLON
		;
single_multi__property:
		single_valued_property 
	| 	multi_valued_property 
		;
inherit__:	AT_INHERIT
	|	;
prop__desc:  property_owner__list
	|	 AT_ALL
		;
property_owner__list:
		property_owner 
	|	property_owner__list AT_COMMA property_owner
		;	

single_valued_property: property_type_designator AT_ASSOCIATION default_property_expression
	|	property_type_designator 
		;

		// { List of }+  ??? What the hell is this 
multi_valued_property:
		AT_LIST AT_OF  property_type_designator default_property_expression__assign
	|	AT_LIST AT_OF  property_type_designator
		;
default_property_expression__assign:
		AT_ASSOCIATION AT_LEFT_PARENTHESIS default_property_expression__list AT_RIGHT_PARENTHESIS
		;
default_property_expression__list:
		 default_property_expression
	|	 default_property_expression__list AT_COMMA default_property_expression
		;

property_owner: classifier_category_reference
		;

		// property constant with optional default value.
property_constant:
		identifier // property_constant_identifier
		AT_COLON AT_CONSTANT
		property_type_designator AT_ASSOCIATION property_value AT_SEMICOLON
		;
		
		// General definitions....................
		// Most of these may be incorrect ?!? But I still don't understand all the grammar!
annex_identifier:
		AT_IDENTIFIER
		;
annex_specific_language_constructs:
		AT_IDENTIFIER  // To be extended.
		;

default_property_expression:
		AT_IDENTIFIER
		;


		// ================================================================
		// ================================================================
		//      GENERIC CONSTRUCTIONS 
		//  {identifier :: identifier}   id_2col_id_l
		//  {identifier . identifier}    id_dot_id_l
		//  {identifier , identifier}    id_comma_id_l 
		//  etc....
		// ================================================================
		// ================================================================
		// Here an identier of the expected type may be checked... probably
		//

annex_specific_path:
		AT_IDENTIFIER          {;}
	;
annex_specific_reusable_constructs:
		AT_IDENTIFIER          {;}
	;
identifier:	
		AT_IDENTIFIER          {;}
	;

%%
 /* -------------------------------------------------------*/
void yyerror(const char *s, ...) {
  va_list ap;
  va_start(ap, s);

  
  fprintf(stderr, "%s:%d:%d  error: ", filename, yylineno,yylloc.first_line);

  vfprintf(stderr, s, ap);
  fprintf(stderr, "\n");exit(-1);

}

 /* -------------------------------------------------------*/
void lyyerror(YYLTYPE *t, char *s, ...) {
  va_list ap;
  va_start(ap, s);
  


  if(t->first_line)
    fprintf(stderr, "%s:%d.%d: error: ", filename, t->first_line, t->first_column);
  vfprintf(stderr, s, ap);
  fprintf(stderr, "\n");
  exit(-1);
}

void print_usage(){
  fprintf(stderr,"\nUsage:\n");
  fprintf(stderr,"\tSupported lanaguages: C\n");
}



void initialize(){
  no_elements=0;

  buffer_text = buffer_text_ptr = malloc(BUFF_SIZE);
  if (!buffer_text) { printf("Out of memory\n"); exit(-1);}

  buffer_params = buffer_params_ptr = malloc(BUFF_SIZE);
  if (!buffer_params) { printf("Out of memory\n"); exit(-1);}

  output = output_ptr = malloc(BUFF_SIZE);
  if (!output) { printf("Out of memory\n"); exit(-1);}



}


/* -------------------------------------------------------*/
int main(int argc, char *argv[]) {
  initialize();
  
  parser_name=argv[0];

  if (argc<2) {
    fprintf(stderr,"%s error: filename expected.\n",parser_name);
    exit(-1);
  }
  if(argc>2) {
    fprintf(stderr,"%s error: too many parameters.\n",parser_name);
    exit(-1);
  }

  filename = argv[1];
  FILE *f = fopen(argv[1], "r");
  
  if(!f) {
    perror(argv[1]);
    exit (-1);
  }
  yyrestart(f);
  return yyparse();
}
