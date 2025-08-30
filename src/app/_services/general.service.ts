import { Injectable } from '@angular/core';

@Injectable({
    providedIn: 'root'
})
export class GeneralService {

    constructor() { }

    levenshteinDistance(s1: string, s2: string): number {
        const m = s1.length;
        const n = s2.length;
        const dp: number[][] = [];

        for (let i = 0; i <= m; i++) {
            dp[i] = [];
            for (let j = 0; j <= n; j++) {
                if (i === 0) dp[i][j] = j;
                else if (j === 0) dp[i][j] = i;
                else {
                    const cost = s1.charAt(i - 1) === s2.charAt(j - 1) ? 0 : 1;
                    dp[i][j] = Math.min(
                        dp[i - 1][j - 1] + cost,
                        dp[i][j - 1] + 1,
                        dp[i - 1][j] + 1
                    );
                }
            }
        }

        return dp[m][n];
    }

    findMostMatchingKeyword(target: string, keywords: string[]): string | null {
        let bestMatch: string | null = null;
        let bestScore = Infinity;

        for (const keyword of keywords) {
            const score = this.levenshteinDistance(target, keyword);

            if (score < bestScore) {
                bestMatch = keyword;
                bestScore = score;
            }
        }

        return bestMatch;
    }

    removeUnderscore(word: String) {
        let out = word;
        if (word.length > 1) {
            out = word.replace(/_/g, ' ');
        }
        return out
    }

    checkScore(score: number) {
        if (score > 50 && score < 75) {
            return "primary";
        }
        else if (score >= 75) {
            return "success";
        }
        else if (score <= 50 && score > 30) {
            return "warning";
        }
        else {
            return "danger";
        }
    }


    getCountryByCode(codeToFind: string): string | undefined {
        let countryArray = this.getCountryListJSON()
        const country = countryArray.find((country) => country.code === codeToFind);
        return country ? country.name : undefined;
    }


    getCountryListJSON() {
        return [{ "name": "Afghanistan", "dial_code": "93", "code": "AF" }, { "name": "Aland Islands", "dial_code": "358", "code": "AX" }, { "name": "Albania", "dial_code": "355", "code": "AL" }, { "name": "Algeria", "dial_code": "213", "code": "DZ" }, { "name": "AmericanSamoa", "dial_code": "1 684", "code": "AS" }, { "name": "Andorra", "dial_code": "376", "code": "AD" }, { "name": "Angola", "dial_code": "244", "code": "AO" }, { "name": "Anguilla", "dial_code": "1 264", "code": "AI" }, { "name": "Antarctica", "dial_code": "672", "code": "AQ" }, { "name": "Antigua and Barbuda", "dial_code": "1268", "code": "AG" }, { "name": "Argentina", "dial_code": "54", "code": "AR" }, { "name": "Armenia", "dial_code": "374", "code": "AM" }, { "name": "Aruba", "dial_code": "297", "code": "AW" }, { "name": "Australia", "dial_code": "61", "code": "AU" }, { "name": "Austria", "dial_code": "43", "code": "AT" }, { "name": "Azerbaijan", "dial_code": "994", "code": "AZ" }, { "name": "Bahamas", "dial_code": "1 242", "code": "BS" }, { "name": "Bahrain", "dial_code": "973", "code": "BH" }, { "name": "Bangladesh", "dial_code": "880", "code": "BD" }, { "name": "Barbados", "dial_code": "1 246", "code": "BB" }, { "name": "Belarus", "dial_code": "375", "code": "BY" }, { "name": "Belgium", "dial_code": "32", "code": "BE" }, { "name": "Belize", "dial_code": "501", "code": "BZ" }, { "name": "Benin", "dial_code": "229", "code": "BJ" }, { "name": "Bermuda", "dial_code": "1 441", "code": "BM" }, { "name": "Bhutan", "dial_code": "975", "code": "BT" }, { "name": "Bolivia, Plurinational State of", "dial_code": "591", "code": "BO" }, { "name": "Bosnia and Herzegovina", "dial_code": "387", "code": "BA" }, { "name": "Botswana", "dial_code": "267", "code": "BW" }, { "name": "Brazil", "dial_code": "55", "code": "BR" }, { "name": "British Indian Ocean Territory", "dial_code": "246", "code": "IO" }, { "name": "Brunei Darussalam", "dial_code": "673", "code": "BN" }, { "name": "Bulgaria", "dial_code": "359", "code": "BG" }, { "name": "Burkina Faso", "dial_code": "226", "code": "BF" }, { "name": "Burundi", "dial_code": "257", "code": "BI" }, { "name": "Cambodia", "dial_code": "855", "code": "KH" }, { "name": "Cameroon", "dial_code": "237", "code": "CM" }, { "name": "Canada", "dial_code": "1", "code": "CA" }, { "name": "Cape Verde", "dial_code": "238", "code": "CV" }, { "name": "Cayman Islands", "dial_code": " 345", "code": "KY" }, { "name": "Central African Republic", "dial_code": "236", "code": "CF" }, { "name": "Chad", "dial_code": "235", "code": "TD" }, { "name": "Chile", "dial_code": "56", "code": "CL" }, { "name": "China", "dial_code": "86", "code": "CN" }, { "name": "Christmas Island", "dial_code": "61", "code": "CX" }, { "name": "Cocos (Keeling) Islands", "dial_code": "61", "code": "CC" }, { "name": "Colombia", "dial_code": "57", "code": "CO" }, { "name": "Comoros", "dial_code": "269", "code": "KM" }, { "name": "Congo", "dial_code": "242", "code": "CG" }, { "name": "Congo, The Democratic Republic of the Congo", "dial_code": "243", "code": "CD" }, { "name": "Cook Islands", "dial_code": "682", "code": "CK" }, { "name": "Costa Rica", "dial_code": "506", "code": "CR" }, { "name": "Cote d'Ivoire", "dial_code": "225", "code": "CI" }, { "name": "Croatia", "dial_code": "385", "code": "HR" }, { "name": "Cuba", "dial_code": "53", "code": "CU" }, { "name": "Cyprus", "dial_code": "357", "code": "CY" }, { "name": "Czech Republic", "dial_code": "420", "code": "CZ" }, { "name": "Denmark", "dial_code": "45", "code": "DK" }, { "name": "Djibouti", "dial_code": "253", "code": "DJ" }, { "name": "Dominica", "dial_code": "1 767", "code": "DM" }, { "name": "Dominican Republic", "dial_code": "1 849", "code": "DO" }, { "name": "Ecuador", "dial_code": "593", "code": "EC" }, { "name": "Egypt", "dial_code": "20", "code": "EG" }, { "name": "El Salvador", "dial_code": "503", "code": "SV" }, { "name": "Equatorial Guinea", "dial_code": "240", "code": "GQ" }, { "name": "Eritrea", "dial_code": "291", "code": "ER" }, { "name": "Estonia", "dial_code": "372", "code": "EE" }, { "name": "Ethiopia", "dial_code": "251", "code": "ET" }, { "name": "Falkland Islands (Malvinas)", "dial_code": "500", "code": "FK" }, { "name": "Faroe Islands", "dial_code": "298", "code": "FO" }, { "name": "Fiji", "dial_code": "679", "code": "FJ" }, { "name": "Finland", "dial_code": "358", "code": "FI" }, { "name": "France", "dial_code": "33", "code": "FR" }, { "name": "French Guiana", "dial_code": "594", "code": "GF" }, { "name": "French Polynesia", "dial_code": "689", "code": "PF" }, { "name": "Gabon", "dial_code": "241", "code": "GA" }, { "name": "Gambia", "dial_code": "220", "code": "GM" }, { "name": "Georgia", "dial_code": "995", "code": "GE" }, { "name": "Germany", "dial_code": "49", "code": "DE" }, { "name": "Ghana", "dial_code": "233", "code": "GH" }, { "name": "Gibraltar", "dial_code": "350", "code": "GI" }, { "name": "Greece", "dial_code": "30", "code": "GR" }, { "name": "Greenland", "dial_code": "299", "code": "GL" }, { "name": "Grenada", "dial_code": "1 473", "code": "GD" }, { "name": "Guadeloupe", "dial_code": "590", "code": "GP" }, { "name": "Guam", "dial_code": "1 671", "code": "GU" }, { "name": "Guatemala", "dial_code": "502", "code": "GT" }, { "name": "Guernsey", "dial_code": "44", "code": "GG" }, { "name": "Guinea", "dial_code": "224", "code": "GN" }, { "name": "Guinea-Bissau", "dial_code": "245", "code": "GW" }, { "name": "Guyana", "dial_code": "595", "code": "GY" }, { "name": "Haiti", "dial_code": "509", "code": "HT" }, { "name": "Holy See (Vatican City State)", "dial_code": "379", "code": "VA" }, { "name": "Honduras", "dial_code": "504", "code": "HN" }, { "name": "Hong Kong", "dial_code": "852", "code": "HK" }, { "name": "Hungary", "dial_code": "36", "code": "HU" }, { "name": "Iceland", "dial_code": "354", "code": "IS" }, { "name": "India", "dial_code": "91", "code": "IN" }, { "name": "Indonesia", "dial_code": "62", "code": "ID" }, { "name": "Iran, Islamic Republic of Persian Gulf", "dial_code": "98", "code": "IR" }, { "name": "Iraq", "dial_code": "964", "code": "IQ" }, { "name": "Ireland", "dial_code": "353", "code": "IE" }, { "name": "Isle of Man", "dial_code": "44", "code": "IM" }, { "name": "Israel", "dial_code": "972", "code": "IL" }, { "name": "Italy", "dial_code": "39", "code": "IT" }, { "name": "Jamaica", "dial_code": "1 876", "code": "JM" }, { "name": "Japan", "dial_code": "81", "code": "JP" }, { "name": "Jersey", "dial_code": "44", "code": "JE" }, { "name": "Jordan", "dial_code": "962", "code": "JO" }, { "name": "Kazakhstan", "dial_code": "7 7", "code": "KZ" }, { "name": "Kenya", "dial_code": "254", "code": "KE" }, { "name": "Kiribati", "dial_code": "686", "code": "KI" }, { "name": "Korea, Democratic People's Republic of Korea", "dial_code": "850", "code": "KP" }, { "name": "Korea, Republic of South Korea", "dial_code": "82", "code": "KR" }, { "name": "Kuwait", "dial_code": "965", "code": "KW" }, { "name": "Kyrgyzstan", "dial_code": "996", "code": "KG" }, { "name": "Laos", "dial_code": "856", "code": "LA" }, { "name": "Latvia", "dial_code": "371", "code": "LV" }, { "name": "Lebanon", "dial_code": "961", "code": "LB" }, { "name": "Lesotho", "dial_code": "266", "code": "LS" }, { "name": "Liberia", "dial_code": "231", "code": "LR" }, { "name": "Libyan Arab Jamahiriya", "dial_code": "218", "code": "LY" }, { "name": "Liechtenstein", "dial_code": "423", "code": "LI" }, { "name": "Lithuania", "dial_code": "370", "code": "LT" }, { "name": "Luxembourg", "dial_code": "352", "code": "LU" }, { "name": "Macao", "dial_code": "853", "code": "MO" }, { "name": "Macedonia", "dial_code": "389", "code": "MK" }, { "name": "Madagascar", "dial_code": "261", "code": "MG" }, { "name": "Malawi", "dial_code": "265", "code": "MW" }, { "name": "Malaysia", "dial_code": "60", "code": "MY" }, { "name": "Maldives", "dial_code": "960", "code": "MV" }, { "name": "Mali", "dial_code": "223", "code": "ML" }, { "name": "Malta", "dial_code": "356", "code": "MT" }, { "name": "Marshall Islands", "dial_code": "692", "code": "MH" }, { "name": "Martinique", "dial_code": "596", "code": "MQ" }, { "name": "Mauritania", "dial_code": "222", "code": "MR" }, { "name": "Mauritius", "dial_code": "230", "code": "MU" }, { "name": "Mayotte", "dial_code": "262", "code": "YT" }, { "name": "Mexico", "dial_code": "52", "code": "MX" }, { "name": "Micronesia, Federated States of Micronesia", "dial_code": "691", "code": "FM" }, { "name": "Moldova", "dial_code": "373", "code": "MD" }, { "name": "Monaco", "dial_code": "377", "code": "MC" }, { "name": "Mongolia", "dial_code": "976", "code": "MN" }, { "name": "Montenegro", "dial_code": "382", "code": "ME" }, { "name": "Montserrat", "dial_code": "1664", "code": "MS" }, { "name": "Morocco", "dial_code": "212", "code": "MA" }, { "name": "Mozambique", "dial_code": "258", "code": "MZ" }, { "name": "Myanmar", "dial_code": "95", "code": "MM" }, { "name": "Namibia", "dial_code": "264", "code": "NA" }, { "name": "Nauru", "dial_code": "674", "code": "NR" }, { "name": "Nepal", "dial_code": "977", "code": "NP" }, { "name": "Netherlands", "dial_code": "31", "code": "NL" }, { "name": "Netherlands Antilles", "dial_code": "599", "code": "AN" }, { "name": "New Caledonia", "dial_code": "687", "code": "NC" }, { "name": "New Zealand", "dial_code": "64", "code": "NZ" }, { "name": "Nicaragua", "dial_code": "505", "code": "NI" }, { "name": "Niger", "dial_code": "227", "code": "NE" }, { "name": "Nigeria", "dial_code": "234", "code": "NG" }, { "name": "Niue", "dial_code": "683", "code": "NU" }, { "name": "Norfolk Island", "dial_code": "672", "code": "NF" }, { "name": "Northern Mariana Islands", "dial_code": "1 670", "code": "MP" }, { "name": "Norway", "dial_code": "47", "code": "NO" }, { "name": "Oman", "dial_code": "968", "code": "OM" }, { "name": "Pakistan", "dial_code": "92", "code": "PK" }, { "name": "Palau", "dial_code": "680", "code": "PW" }, { "name": "Palestinian Territory, Occupied", "dial_code": "970", "code": "PS" }, { "name": "Panama", "dial_code": "507", "code": "PA" }, { "name": "Papua New Guinea", "dial_code": "675", "code": "PG" }, { "name": "Paraguay", "dial_code": "595", "code": "PY" }, { "name": "Peru", "dial_code": "51", "code": "PE" }, { "name": "Philippines", "dial_code": "63", "code": "PH" }, { "name": "Pitcairn", "dial_code": "872", "code": "PN" }, { "name": "Poland", "dial_code": "48", "code": "PL" }, { "name": "Portugal", "dial_code": "351", "code": "PT" }, { "name": "Puerto Rico", "dial_code": "1 939", "code": "PR" }, { "name": "Qatar", "dial_code": "974", "code": "QA" }, { "name": "Romania", "dial_code": "40", "code": "RO" }, { "name": "Russia", "dial_code": "7", "code": "RU" }, { "name": "Rwanda", "dial_code": "250", "code": "RW" }, { "name": "Reunion", "dial_code": "262", "code": "RE" }, { "name": "Saint Barthelemy", "dial_code": "590", "code": "BL" }, { "name": "Saint Helena, Ascension and Tristan Da Cunha", "dial_code": "290", "code": "SH" }, { "name": "Saint Kitts and Nevis", "dial_code": "1 869", "code": "KN" }, { "name": "Saint Lucia", "dial_code": "1 758", "code": "LC" }, { "name": "Saint Martin", "dial_code": "590", "code": "MF" }, { "name": "Saint Pierre and Miquelon", "dial_code": "508", "code": "PM" }, { "name": "Saint Vincent and the Grenadines", "dial_code": "1 784", "code": "VC" }, { "name": "Samoa", "dial_code": "685", "code": "WS" }, { "name": "San Marino", "dial_code": "378", "code": "SM" }, { "name": "Sao Tome and Principe", "dial_code": "239", "code": "ST" }, { "name": "Saudi Arabia", "dial_code": "966", "code": "SA" }, { "name": "Senegal", "dial_code": "221", "code": "SN" }, { "name": "Serbia", "dial_code": "381", "code": "RS" }, { "name": "Seychelles", "dial_code": "248", "code": "SC" }, { "name": "Sierra Leone", "dial_code": "232", "code": "SL" }, { "name": "Singapore", "dial_code": "65", "code": "SG" }, { "name": "Slovakia", "dial_code": "421", "code": "SK" }, { "name": "Slovenia", "dial_code": "386", "code": "SI" }, { "name": "Solomon Islands", "dial_code": "677", "code": "SB" }, { "name": "Somalia", "dial_code": "252", "code": "SO" }, { "name": "South Africa", "dial_code": "27", "code": "ZA" }, { "name": "South Georgia and the South Sandwich Islands", "dial_code": "500", "code": "GS" }, { "name": "Spain", "dial_code": "34", "code": "ES" }, { "name": "Sri Lanka", "dial_code": "94", "code": "LK" }, { "name": "Sudan", "dial_code": "249", "code": "SD" }, { "name": "Suriname", "dial_code": "597", "code": "SR" }, { "name": "Svalbard and Jan Mayen", "dial_code": "47", "code": "SJ" }, { "name": "Swaziland", "dial_code": "268", "code": "SZ" }, { "name": "Sweden", "dial_code": "46", "code": "SE" }, { "name": "Switzerland", "dial_code": "41", "code": "CH" }, { "name": "Syrian Arab Republic", "dial_code": "963", "code": "SY" }, { "name": "Taiwan", "dial_code": "886", "code": "TW" }, { "name": "Tajikistan", "dial_code": "992", "code": "TJ" }, { "name": "Tanzania, United Republic of Tanzania", "dial_code": "255", "code": "TZ" }, { "name": "Thailand", "dial_code": "66", "code": "TH" }, { "name": "Timor-Leste", "dial_code": "670", "code": "TL" }, { "name": "Togo", "dial_code": "228", "code": "TG" }, { "name": "Tokelau", "dial_code": "690", "code": "TK" }, { "name": "Tonga", "dial_code": "676", "code": "TO" }, { "name": "Trinidad and Tobago", "dial_code": "1 868", "code": "TT" }, { "name": "Tunisia", "dial_code": "216", "code": "TN" }, { "name": "Turkey", "dial_code": "90", "code": "TR" }, { "name": "Turkmenistan", "dial_code": "993", "code": "TM" }, { "name": "Turks and Caicos Islands", "dial_code": "1 649", "code": "TC" }, { "name": "Tuvalu", "dial_code": "688", "code": "TV" }, { "name": "Uganda", "dial_code": "256", "code": "UG" }, { "name": "Ukraine", "dial_code": "380", "code": "UA" }, { "name": "United Arab Emirates", "dial_code": "971", "code": "AE" }, { "name": "United Kingdom", "dial_code": "44", "code": "GB" }, { "name": "United States", "dial_code": "1", "code": "US" }, { "name": "Uruguay", "dial_code": "598", "code": "UY" }, { "name": "Uzbekistan", "dial_code": "998", "code": "UZ" }, { "name": "Vanuatu", "dial_code": "678", "code": "VU" }, { "name": "Venezuela, Bolivarian Republic of Venezuela", "dial_code": "58", "code": "VE" }, { "name": "Vietnam", "dial_code": "84", "code": "VN" }, { "name": "Virgin Islands, British", "dial_code": "1 284", "code": "VG" }, { "name": "Virgin Islands, U.S.", "dial_code": "1 340", "code": "VI" }, { "name": "Wallis and Futuna", "dial_code": "681", "code": "WF" }, { "name": "Yemen", "dial_code": "967", "code": "YE" }, { "name": "Zambia", "dial_code": "260", "code": "ZM" }, { "name": "Zimbabwe", "dial_code": "263", "code": "ZW" }]
    }


    getColors() {

        return ["#63b598", "#ce7d78", "#ea9e70", "#a48a9e", "#c6e1e8", "#648177", "#0d5ac1", "#f205e6", "#1c0365", "#14a9ad", "#4ca2f9", "#a4e43f", "#d298e2", "#6119d0", "#d2737d", "#c0a43c", "#f2510e", "#651be6", "#79806e", "#61da5e", "#cd2f00", "#9348af", "#01ac53", "#c5a4fb", "#996635", "#b11573", "#4bb473", "#75d89e", "#2f3f94", "#2f7b99", "#da967d", "#34891f", "#b0d87b", "#ca4751", "#7e50a8", "#c4d647", "#e0eeb8", "#11dec1", "#289812", "#566ca0", "#ffdbe1", "#2f1179", "#935b6d", "#916988", "#513d98", "#aead3a", "#9e6d71", "#4b5bdc", "#0cd36d", "#250662", "#cb5bea", "#228916", "#ac3e1b", "#df514a", "#539397", "#880977", "#f697c1", "#ba96ce", "#679c9d", "#c6c42c", "#5d2c52", "#48b41b", "#e1cf3b", "#5be4f0", "#57c4d8", "#a4d17a", "#225b8", "#be608b", "#96b00c", "#088baf", "#f158bf", "#e145ba", "#ee91e3", "#05d371", "#5426e0", "#4834d0", "#802234", "#6749e8", "#0971f0", "#8fb413", "#b2b4f0", "#c3c89d", "#c9a941", "#41d158", "#fb21a3", "#51aed9", "#5bb32d", "#807fb", "#21538e", "#89d534", "#d36647", "#7fb411", "#0023b8", "#3b8c2a", "#986b53", "#f50422", "#983f7a", "#ea24a3", "#79352c", "#521250", "#c79ed2", "#d6dd92", "#e33e52", "#b2be57", "#fa06ec", "#1bb699", "#6b2e5f", "#64820f", "#1c271", "#21538e", "#89d534", "#d36647", "#7fb411", "#0023b8", "#3b8c2a", "#986b53", "#f50422", "#983f7a", "#ea24a3", "#79352c", "#521250", "#c79ed2", "#d6dd92", "#e33e52", "#b2be57", "#fa06ec", "#1bb699", "#6b2e5f", "#64820f", "#1c271", "#9cb64a", "#996c48", "#9ab9b7", "#06e052", "#e3a481", "#0eb621", "#fc458e", "#b2db15", "#aa226d", "#792ed8", "#73872a", "#520d3a", "#cefcb8", "#a5b3d9", "#7d1d85", "#c4fd57", "#f1ae16", "#8fe22a", "#ef6e3c", "#243eeb", "#1dc18", "#dd93fd", "#3f8473", "#e7dbce", "#421f79", "#7a3d93", "#635f6d", "#93f2d7", "#9b5c2a", "#15b9ee", "#0f5997", "#409188", "#911e20", "#1350ce", "#10e5b1", "#fff4d7", "#cb2582", "#ce00be", "#32d5d6", "#17232", "#608572", "#c79bc2", "#00f87c", "#77772a", "#6995ba", "#fc6b57", "#f07815", "#8fd883", "#060e27", "#96e591", "#21d52e", "#d00043", "#b47162", "#1ec227", "#4f0f6f", "#1d1d58", "#947002", "#bde052", "#e08c56", "#28fcfd", "#bb09b", "#36486a", "#d02e29", "#1ae6db", "#3e464c", "#a84a8f", "#911e7e", "#3f16d9", "#0f525f", "#ac7c0a", "#b4c086", "#c9d730", "#30cc49", "#3d6751", "#fb4c03", "#640fc1", "#62c03e", "#d3493a", "#88aa0b", "#406df9", "#615af0", "#4be47", "#2a3434", "#4a543f", "#79bca0", "#a8b8d4", "#00efd4", "#7ad236", "#7260d8", "#1deaa7", "#06f43a", "#823c59", "#e3d94c", "#dc1c06", "#f53b2a", "#b46238", "#2dfff6", "#a82b89", "#1a8011", "#436a9f", "#1a806a", "#4cf09d", "#c188a2", "#67eb4b", "#b308d3", "#fc7e41", "#af3101", "#ff065", "#71b1f4", "#a2f8a5", "#e23dd0", "#d3486d", "#00f7f9", "#474893", "#3cec35", "#1c65cb", "#5d1d0c", "#2d7d2a", "#ff3420", "#5cdd87", "#a259a4", "#e4ac44", "#1bede6", "#8798a4", "#d7790f", "#b2c24f", "#de73c2", "#d70a9c", "#25b67", "#88e9b8", "#c2b0e2", "#86e98f", "#ae90e2", "#1a806b", "#436a9e", "#0ec0ff", "#f812b3", "#b17fc9", "#8d6c2f", "#d3277a", "#2ca1ae", "#9685eb", "#8a96c6", "#dba2e6", "#76fc1b", "#608fa4", "#20f6ba", "#07d7f6", "#dce77a", "#77ecca"]

    }

    UserPayTypes() {
        return [{ "name": "Fixed Allowance", "code": "fixed" }, { "name": "Commission Based", "code": "commission" }]

    }



    userTypes() {
        return [{ title: 'Agent', rank: '4', type: 'AG' }, { title: 'Admin', rank: '1', type: 'AD' }, { title: 'H.R', rank: '2', type: 'HR' }, { title: 'Accounts', rank: '2', type: 'AC' }, { title: 'Employee', rank: '2', type: 'AE' }];
    }

    checkUserType(rank: string) {

        let type = 'User'
        if (rank == 'AD') {
            type = 'Admin'
        }
        if (rank == 'AE') {
            type = 'Employee'
        }
        if (rank == 'AG') {
            type = 'Agent'
        }
        if (rank == 'HR') {
            type = 'H.R'
        }
        if (rank == 'AC') {
            type = 'Accounts'
        }
        return type;
    }

    riskScore(score: any) {
        if (score > 50 && score <= 100) {
            return "High Risk";
        } else if (score > 25 && score <= 50) {
            return "Medium Risk";
        } else {
            return "Low Risk";
        }
    }

    checkScoreAML(score: any) {
        if (score >= 75) {
            return "danger";
        }
        else if (score < 75 && score >= 50) {
            return "warning";
        }
        else if (score < 50 && score > 30) {
            return "primary";
        }
        else if (score <= 30) {
            return "success";
        }
        else {
            return "light";
        }

    }
    checkScoreAMLcode(score: any) {
        if (score >= 75) {
            return "#f00";
        }
        else if (score < 75 && score >= 50) {
            return "#fa8313";
        }
        else if (score < 50 && score > 30) {
            return "#2870e7";
        }
        else if (score <= 30) {
            return "#2ecc71";
        }
        else {
            return "light";
        }

    }


    paymentModeList() {
        return [{ title: 'Cash', id: 'cash' }, { title: 'Bank transfers', id: 'bank_transfer' },
        { id: 'cheque', title: 'Cheque' }, { id: 'wps', title: 'WPS' }]
    }
    voucherTypeList() {
        return [{ title: 'Deal', id: 'deal' }, { title: 'General', id: 'general' }]
    }

    invoiceStatusList() {
        return [{ title: 'Fully Recieved', id: 'fully_recieved' }, { title: 'Partially recieved', id: 'partially_recieved' },
        { id: 'pending', title: 'Pending' }, { id: 'waiting_for_approval', title: 'Waiting for approval' }]
    }

    sourceList() {
        return [{ title: 'LMS', id: 'LMS' }, { title: 'Agent data', id: 'agent_data' },
        { id: 'direct', title: 'Direct' }
        ]
    }


    leadCategoryList() {
        return [
            { title: 'Rent', id: 'rent' }, { title: 'Sale', id: 'sale' },
            { id: 'resale', title: 'Resale' },
            { id: 'offplan', title: 'Off-plan' }
        ]

    }


    fyList(): number[] {
        return [2021, 2022, 2023, 2024, 2025];
    }
    priorityList() {
        return [
            { name: 'High', slug: 'high' },
            { name: 'Medium', slug: 'medium' },
            { name: 'Low', slug: 'low' }
        ]
    }


    chequeRequestStatus(status: any) {
        let statusAttribute = { color: 'cheq-warning', title: 'unknown', order: 0 };
        if (status == 'VER_PEND') {
            statusAttribute = { color: 'cheq-danger', title: 'Verification Pending', order: 1 };
        }
        else if (status == 'APP_PEND') {
            statusAttribute = { color: 'cheq-warning', title: 'Approval Pending', order: 2 };
        }
        else if (status == 'APP_DONE') {
            statusAttribute = { color: 'cheq-primary', title: 'Manager Approved', order: 3 };
        }
        else if (status == 'SENT') {
            statusAttribute = { color: 'cheq-purple', title: 'Sent to Apparel', order: 4 };
        }
        else if (status == 'RECE') {
            statusAttribute = { color: 'cheq-success', title: 'Cheque Recieved', order: 5 };
        }
        return statusAttribute;
    }

    chequeRequestStatusList() {

        return [
            { slug: 'VER_PEND', color: 'cheq-danger', title: 'Verification Pending', order: 1 },
            { slug: 'APP_PEND', color: 'cheq-warning', title: 'Approval Pending', order: 2 },
            { slug: 'APP_DONE', color: 'cheq-primary', title: 'Manager Approved', order: 3 },
            { slug: 'RECE', color: 'cheq-success', title: 'Cheque Recieved', order: 5 },
            { slug: 'SENT', color: 'cheq-purple', title: 'Sent to Apparel', order: 4 }
        ]

    }



    ticketStatus(status: any) {
        let statusAttribute = { color: 'ticket-warning', title: 'unknown', order: 0 };
        if (status == 'NEW') {
            statusAttribute = { color: 'ticket-warning', title: 'Pending', order: 1 };
        }
        else if (status == 'OPEN') {
            statusAttribute = { color: 'ticket-open', title: 'Ticket Open', order: 2 };
        }
        else if (status == 'CLOSED') {
            statusAttribute = { color: 'ticket-closed', title: 'Ticket Closed', order: 3 };
        }
        return statusAttribute;
    }


    taskStatus(status: any) {
        let statusAttribute = { color: 'task-pending', title: 'Unknown' };
        if (status == 'NEW') {
            statusAttribute = { color: 'task-pending', title: 'Pending' };
        }
        else if (status == 'OPEN') {
            statusAttribute = { color: 'task-open', title: 'In Progress' };
        }
        else if (status == 'DONE') {
            statusAttribute = { color: 'task-done-bg', title: 'Task Closed' };
        }
        else if (status == 'REJECTED') {
            statusAttribute = { color: 'task-rejected', title: 'Task Declined' };
        }
        else if (status == 'ACCEPT') {
            statusAttribute = { color: 'task-accept', title: 'Task Accepted' };
        }
        return statusAttribute;
    }

    complexityList() {
        return [
            { name: 'Easy', slug: 'easy' },
            { name: 'Moderate', slug: 'moderate' },
            { name: 'Complex', slug: 'complex' }
        ]
    }

    priorityStatus(status: any) {
        let statusAttribute = { color: 'ticket-warning', title: 'unknown', order: 0 };
        if (status == 'high') {
            statusAttribute = { color: 'ticket-rejected', title: 'High', order: 1 };
        }
        else if (status == 'medium') {
            statusAttribute = { color: 'ticket-warning', title: 'Medium', order: 2 };
        }
        else if (status == 'low') {
            statusAttribute = { color: 'bg-low', title: 'Low', order: 3 };
        }
        return statusAttribute;
    }



    colorTest(percent: any) {
        let percent_color = 'dark'
        if (percent <= 50) {
            percent_color = 'warning'
        }
        if (percent > 50 && percent <= 70) {
            percent_color = 'primary'
        }
        if (percent > 70) {
            percent_color = 'success'
        }
        return percent_color
    }



    getFundArray() {
        return [
            { name: 'Rental', slug: 'rental' },
            { name: 'Inheritance', slug: 'inheritance' },
            { name: 'Salary earnings', slug: 'salary-earnings' },
            { name: 'Investment income', slug: 'investment-income' },
            { name: 'Sale of property', slug: 'sale-of-property' },
            { name: 'Business Earnings', slug: 'business-earnings' },
            { name: 'sale of company/business', slug: 'sale-of-company-or-business' },
            { name: 'Other', slug: 'other' },

        ]
    }

    getEmirateArray() {
        return [{ name: 'Dubai', slug: 'dubai' },
        { name: 'Abu Dhabi', slug: 'abu-dhabi' },
        { name: 'Sharjah', slug: 'sharjah' },
        { name: 'Umm Al Qaiwain', slug: 'umm-al-qaiwain' },
        { name: 'Fujairah', slug: 'fujairah' },
        { name: 'Ajman', slug: 'ajman' },
        { name: 'Ras Al Khaimah', slug: 'ras-al-khaimah' }]
    }

    getScreening(status: any) {
        let amObj = { name: '', slug: '' }
        switch (status) {
            case 'PEP':
                amObj = { name: 'PEP Identified', slug: 'PEP' }
                break;
            case 'relevant_list':
                amObj = { name: 'On Relevant List', slug: 'relevant_list' }
                break;
            case 'negative_news':
                amObj = { name: 'Negative news', slug: 'negative_news' }
                break;
            case 'screened':
                amObj = { name: 'Screened, PEP not Identified, not on relevant List', slug: 'screened' }
                break;
            default:
                amObj = { name: 'N/A', slug: '' }
                break;
        }
        return amObj;
    }

    getScreeningArray() {
        return [{ name: 'PEP Identified', slug: 'PEP' },
        { name: 'On Relevant List', slug: 'relevant_list' },
        { name: 'Negative news', slug: 'negative_news' },
        { name: 'Screened, PEP not Identified, not on relevant List', slug: 'screened' }
        ]
    }

    getLeaveStatus(status: any) {
        let amObj = { title: '', color: '' }
        switch (status) {
            case 'NEW':
                amObj = { color: 'warning', title: 'Pending' };
                break;
            case 'REJECTED':
                amObj = { color: 'red', title: 'Rejected' };
                break;
            case 'APPROVED':
                amObj = { color: 'green', title: 'Approved' };
                break;
            case 'DONE':
                amObj = { color: 'primary', title: 'Done' };
                break;

            default:
                amObj = { title: '', color: '' }
                break;
        }
        return amObj;
    }

    checkCDFStatus(status: any) {
        let statusAttribute = { color: 'warning', title: 'unknown' };
        if (status == 'NEW') {
            statusAttribute = { color: 'warning', title: 'Pending' };
        }
        else if (status == 'APP-COMPLETE') {
            statusAttribute = { color: 'primary', title: 'Approved & Completed' };
        }
        else if (status == 'APP-INCOMPLETE') {
            statusAttribute = { color: 'primary', title: 'Incomplete' };
        }
        else if (status == 'REJ') {
            statusAttribute = { color: 'red', title: 'Rejected' };
        }
        return statusAttribute;
    }


    checkKYCStatus(status: any) {
        let statusAttribute = { color: 'warning', title: 'unknown', desc: 'Initial verificatiopn is pending for approval from complaints department' };
        if (status == 'NEW') {
            statusAttribute = { color: 'warning', title: 'Pending', desc: 'Initial verificatiopn is pending for approval from complaints department' };
        }
        else if (status == 'APP') {
            statusAttribute = { color: 'primary', title: 'Approved & Completed', desc: 'Initial verification has been approved by the Complaints Department.' };
        }
        else if (status == 'APP-REV') {
            statusAttribute = { color: 'primary', title: 'Incomplete', desc: 'Initial verification is incomplete and awaiting further information for review by the Complaints Department.' };
        }
        else if (status == 'REJ') {
            statusAttribute = { color: 'red', title: 'Rejected', desc: 'Initial verification has been rejected by the Complaints Department.' };
        }
        return statusAttribute;
    }




    getTypeListJSON() {
        return [
            { "name": "Apartment", "slug": "apartment", "short": "ap" },
            { "name": "Townhouse", "slug": "townhouse", "short": "th" },
            { "name": "Villa", "slug": "villa", "short": "vh" },
            { "name": "Office", "slug": "office", "short": "of" },
            { "name": "Full Floor", "slug": "full-floor", "short": "ff" },
            { "name": "Retail", "slug": "retail", "short": "re" },
            { "name": "Ware House", "slug": "ware-house", "short": "wh" },
            { "name": "Hotel Apartment", "slug": "hotel-apartment", "short": "ha" },
            { "name": "Bungalow", "slug": "bungalow", "short": "bu" },
            { "name": "Compound", "slug": "compound", "short": "co" },
            { "name": "Duplex", "slug": "duplex", "short": "du" },
            { "name": "Half Floor", "slug": "half-floor", "short": "hf" },
            { "name": "Penthouse", "slug": "penthouse", "short": "ph" },
            { "name": "Whole Building", "slug": "whole-building", "short": "wb" },
            { "name": "Bulk Units", "slug": "bulk-units", "short": "bu" },
            { "name": "Plote", "slug": "plote", "short": "pl" },
            { "name": "Villas Townhouses", "slug": "villa-townhouse", "short": "viorth" },
            { "name": "Residence", "slug": "residential", "short": "residential" }
        ]
    }


    getPassportTypeArray() {
        return ['regular', 'diplomatic', 'other']
    }

    calculateExactTime(baseTime: Date, duration: number, unit: 'minute' | 'hour' | 'day' | 'week'): Date {
        const millisecondsInMinute = 60 * 1000;
        const millisecondsInHour = 60 * 60 * 1000;
        const millisecondsInDay = 24 * 60 * 60 * 1000;
        const millisecondsInWeek = 7 * 24 * 60 * 60 * 1000;

        let timeInMillis = baseTime.getTime(); // Convert the base time to milliseconds

        if (unit === 'minute') {
            timeInMillis += duration * millisecondsInMinute;
        } else if (unit === 'hour') {
            timeInMillis += duration * millisecondsInHour;
        } else if (unit === 'day') {
            timeInMillis += duration * millisecondsInDay;
        } else if (unit === 'week') {
            timeInMillis += duration * millisecondsInWeek;
        }

        const newTime = new Date(timeInMillis); // Convert the result back to a Date object
        return newTime;
    }






}
